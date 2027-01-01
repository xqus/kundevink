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

    public function __construct(
        public readonly Site $site,
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly bool $monthly,
    ) {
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
        return $this->monthly ? 'forrige måned' : 'forrige uke';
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

        if ($this->before->visits > 0) {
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
