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

    /** Kundevink in the last four weeks, for a quiet week. */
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
        $this->recent = $stats->totals($to->copy()->subDays(27), $to)->kundevink;

        $this->kinds = $stats->top('kundevink', $from, $to, 6)->pluck('actions', 'value')->all();
        $this->sources = $stats->top('henviser', $from, $to, 4, 'kundevink')->pluck('kundevink', 'value')->all();

        $pages = $stats->top('side', $from, $to, 3, 'kundevink')->pluck('kundevink', 'value');
        $read = $stats->top('side', $from, $to, 3)->pluck('value');
        $titles = PageTitles::for($site, $pages->keys()->map(strval(...))->merge($read));
        $this->pages = $pages->mapWithKeys(fn ($count, $path) => [$titles[$path] => $count])->all();
        $this->mostRead = $read->map(fn ($path) => $titles[$path])->all();
        $this->tip = Tip::fresh($site, $stats, $from, $to)?->text;
    }

    /** The period a report sent today covers: last week, or last month for monthly reports. */
    public static function latest(Site $site): self
    {
        $today = local_now()->startOfDay();
        $monthly = $site->report_frequency === 'monthly';

        return $monthly
            ? new self($site, $today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->startOfMonth()->subDay(), true)
            : new self($site, $today->copy()->startOfWeek(Carbon::MONDAY)->subWeek(), $today->copy()->startOfWeek(Carbon::MONDAY)->subDay(), false);
    }

    public function subject(): string
    {
        $count = $this->totals->kundevink;

        return match (true) {
            $this->totals->visits === 0 => 'Vi har ikke registrert besøk på nettsiden',
            $count === 0 => 'Ingen tok kontakt via nettsiden '.$this->lastPeriod(),
            default => ($this->monthly ? 'Måneden' : 'Uka').' di på nett: '.$this->customers($count).' tok kontakt',
        };
    }

    public function customers(int $count): string
    {
        return $count === 1 ? '1 kunde' : Format::number($count).' kunder';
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
        $difference = $this->totals->kundevink - $this->before->kundevink;
        $earlier = $this->monthly ? 'måneden før' : 'uka før';

        if ($this->before->visits > 0) {
            $sentences[] = $difference === 0
                ? "Det er like mange som {$earlier}."
                : 'Det er '.Format::words(abs($difference)).' '.($difference > 0 ? 'flere' : 'færre')." enn {$earlier}.";
        }

        $source = array_key_first($this->sources);
        if ($source !== null && $source !== 'Direkte' && $this->totals->kundevink > 1 && $this->sources[$source] > $this->totals->kundevink / 2) {
            $all = $this->sources[$source] === $this->totals->kundevink;
            $sentences[] = ($all ? 'Alle' : 'De fleste')." kom fra {$source}.";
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
        return $source === 'Direkte' ? 'Skrev adressen' : $source;
    }

    private static function list(array $items): string
    {
        $last = array_pop($items);

        return $items ? implode(', ', $items).' og '.$last : $last;
    }
}
