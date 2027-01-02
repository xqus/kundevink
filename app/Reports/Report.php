<?php

namespace App\Reports;

use App\Models\Site;
use App\Stats\PageTitles;
use App\Stats\SiteStats;
use App\Stats\Tip;
use App\Stats\Totals;
use App\Support\Format;
use Illuminate\Support\Carbon;

/** The numbers and sentences in the Monday email. */
class Report
{
    /** Reports go out on Mondays from this hour, where the site belongs. */
    public const SEND_HOUR = 7;

    public readonly Totals $totals;

    public readonly Totals $before;

    /** @var array<string, int> */
    public readonly array $kinds;

    /** @var array<string, int> */
    public readonly array $sources;

    /** @var array<string, int> */
    public readonly array $pages;

    /** @var list<string> */
    public readonly array $mostRead;

    public readonly ?string $tip;

    /** Leads in the last four weeks, for a quiet week. */
    public readonly int $recent;

    /** More visits can still come, so this is only a preview. */
    public readonly bool $unfinished;

    /** @param ?Carbon $sendsOn  the Monday it goes out, for a preview */
    public function __construct(
        public readonly Site $site,
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly bool $monthly,
        public readonly ?Carbon $sendsOn = null,
    ) {
        $this->unfinished = $to->gte($site->today());
        $stats = new SiteStats($site);
        $this->totals = $stats->totals($from, $to);
        $this->before = $monthly
            ? $stats->totals($from->copy()->subMonthNoOverflow(), $from->copy()->subDay())
            : $stats->totals($from->copy()->subWeek(), $to->copy()->subWeek());
        $this->recent = $stats->totals($to->copy()->subDays(27), $to)->leads;

        $this->kinds = $stats->top('lead', $from, $to, 6)->pluck('actions', 'value')->all();
        $this->sources = $stats->top('referrer', $from, $to, 4, 'leads')->pluck('leads', 'value')->all();

        $pages = $stats->top('page', $from, $to, 3, 'leads')->pluck('leads', 'value');
        $read = $stats->top('page', $from, $to, 3)->pluck('value');
        $titles = PageTitles::for($site, $pages->keys()->map(strval(...))->merge($read));
        $this->pages = $pages->mapWithKeys(fn ($count, $path) => [$titles[$path] => $count])->all();
        $this->mostRead = $read->map(fn ($path) => $titles[$path])->all();
        $this->tip = Tip::fresh($site, $stats, $from, $to)?->text;
    }

    /** The period a report sent today covers: last week, or last month for monthly reports. */
    public static function latest(Site $site): self
    {
        $today = $site->today();
        $monthly = $site->report_frequency === 'monthly';

        return $monthly
            ? new self($site, $today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->startOfMonth()->subDay(), true)
            : new self($site, $today->copy()->startOfWeek(Carbon::MONDAY)->subWeek(), $today->copy()->startOfWeek(Carbon::MONDAY)->subDay(), false);
    }

    /** The next report to go out, with the numbers so far. */
    public static function upcoming(Site $site): self
    {
        $now = now($site->timezone);
        $monthly = $site->report_frequency === 'monthly';
        $monday = $now->copy()->startOfDay();
        if (! $monday->isMonday() || $now->hour >= self::SEND_HOUR) {
            $monday = $monday->next(Carbon::MONDAY);
        }
        // A new site gets nothing for a period that ended before its first visit.
        $firstDay = ($site->first_hit_at ?? $now)->copy()->timezone($site->timezone)->startOfDay();

        for (; ; $monday->addWeek()) {
            if ($monthly && $monday->day > 7) {
                continue;
            }
            $from = $monthly ? $monday->copy()->subMonthNoOverflow()->startOfMonth() : $monday->copy()->subWeek();
            $to = $monthly ? $monday->copy()->startOfMonth()->subDay() : $monday->copy()->subDay();
            if ($to->gte($firstDay)) {
                return new self($site, $from, $to, $monthly, $monday->copy());
            }
        }
    }

    /** What the one looking at a preview needs to know about it. */
    public function previewNote(): ?string
    {
        if (! $this->sendsOn) {
            return null;
        }
        $day = fn (Carbon $date, string $format) => $date->copy()->locale('nb')->isoFormat($format);
        $note = $this->site->report_frequency === 'off'
            ? 'Forhåndsvisning. Mandagsmailen er slått av.'
            : 'Forhåndsvisning av mandagsmailen som kommer '.$day($this->sendsOn, 'D. MMMM').'.';

        return $this->unfinished
            ? $note.($this->monthly ? ' Måneden' : ' Uka').' er ikke ferdig, så tallene er fra '.$day($this->from, $this->monthly ? 'D. MMMM' : 'dddd D. MMMM').' til nå.'
            : $note;
    }

    public function subject(): string
    {
        $count = $this->totals->leads;

        return match (true) {
            $this->totals->visits === 0 => 'Vi har ikke registrert besøk på nettsiden',
            $count === 0 => 'Ingen kundevink '.$this->lastPeriod(),
            default => ($this->monthly ? 'Måneden' : 'Uka').' di på nett: '.Format::number($count).' kundevink',
        };
    }

    public function lastPeriod(): string
    {
        return match (true) {
            $this->unfinished => $this->monthly ? 'så langt denne måneden' : 'så langt denne uka',
            default => $this->monthly ? 'forrige måned' : 'forrige uke',
        };
    }

    public function periodName(): string
    {
        return $this->monthly
            ? ucfirst($this->from->locale('nb')->isoFormat('MMMM YYYY'))
            : 'Uke '.$this->from->isoWeek();
    }

    /** "Det er to flere enn uka før. De fleste ringte." */
    public function summary(): string
    {
        $sentences = [];
        $difference = $this->totals->leads - $this->before->leads;
        $earlier = $this->monthly ? 'måneden før' : 'uka før';

        // A part of a week says nothing next to a whole one.
        if ($this->before->visits > 0 && ! $this->unfinished) {
            $sentences[] = $difference === 0
                ? "Det er like mange som {$earlier}."
                : 'Det er '.Format::words(abs($difference)).' '.($difference > 0 ? 'flere' : 'færre')." enn {$earlier}.";
        }

        $source = array_key_first($this->sources);
        if ($source !== null && $source !== 'direct' && $this->totals->leads > 1 && $this->sources[$source] > $this->totals->leads / 2) {
            $all = $this->sources[$source] === $this->totals->leads;
            $sentences[] = ($all ? 'Alle' : 'De fleste').' kom fra '.Format::value('referrer', $source).'.';
        }

        return implode(' ', $sentences);
    }

    /** Why there are no visits. Only a site that has had some can have lost its tracking code. */
    public function noVisits(): string
    {
        return ! $this->unfinished && $this->site->first_hit_at?->lt($this->from)
            ? 'Hvis nettsiden er endret i det siste, kan sporingskoden ha falt ut. Da må den legges inn på nytt.'
            : 'Tallene kommer her når de første besøkene er registrert.';
    }

    public function traffic(): string
    {
        $visits = Format::number($this->totals->visits).' besøk';
        $people = Format::number($this->totals->visitors).' besøkende';
        $read = $this->mostRead ? ' Mest lest: '.self::list($this->mostRead).'.' : '';

        return "{$visits} fra {$people}.{$read}";
    }

    public function sourceName(string $source): string
    {
        return $source === 'direct' ? 'Skrev adressen' : Format::value('referrer', $source);
    }

    private static function list(array $items): string
    {
        $last = array_pop($items);

        return $items ? implode(', ', $items).' og '.$last : $last;
    }
}
