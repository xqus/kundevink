<?php

namespace App\Reports;

use App\Models\Site;
use App\Search\SearchTerms;
use App\Stats\PageTitles;
use App\Stats\SiteStats;
use App\Stats\Tip;
use App\Stats\Totals;
use App\Support\Format;
use App\Support\Period;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** The numbers and sentences in the Monday email. */
class Report
{
    /** Reports go out on Mondays from this hour, where the site belongs. */
    public const SEND_HOUR = 7;

    public readonly Totals $totals;

    public readonly Totals $before;

    /** @var array<string, int> */
    public readonly array $kinds;

    /** @var list<array{label: string, name: string, visitors: ?int, leads: int}> the days of a week. Visitors are null for a day that has not been */
    public readonly array $days;

    /** @var list<array{value: string, name: string, visitors: int, leads: int}> the last one is "Andre" when there are more */
    public readonly array $sources;

    /** @var list<array{name: string, visitors: int, leads: int}> */
    public readonly array $pages;

    /** @var list<array{term: string, clicks: int, impressions: int}> empty without a connection to Google */
    public readonly array $searchTerms;

    /** @var array<string, float> device => share of the visitors */
    public readonly array $devices;

    /** @var array<string, int> city => visitors */
    public readonly array $cities;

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
        $this->days = $monthly ? [] : $this->week($stats->byDay($from, $to));

        $sources = $stats->top('referrer', $from, $to, 4)
            ->map(fn ($row) => ['value' => $row->value, 'name' => $this->sourceName($row->value), 'visitors' => $row->visitors, 'leads' => $row->leads]);
        $others = $this->totals->visitors - $sources->sum('visitors');
        $this->sources = $sources
            ->when($others > 0, fn ($rows) => $rows->push(['value' => '', 'name' => 'Andre', 'visitors' => $others, 'leads' => max(0, $this->totals->leads - $rows->sum('leads'))]))
            ->all();

        $pages = $stats->top('page', $from, $to, 5);
        $titles = PageTitles::for($site, $pages->pluck('value'));
        $this->pages = $pages->map(fn ($row) => ['name' => $titles[$row->value], 'visitors' => $row->visitors, 'leads' => $row->leads])->all();

        $this->searchTerms = $site->loadMissing('searchConnection')->searchConnection?->property === null ? [] : (new SearchTerms($site, new Period($from, $to)))->top(3)
            ->map(fn ($row) => ['term' => $row->term, 'clicks' => (int) $row->clicks, 'impressions' => (int) $row->impressions])->all();

        $devices = $stats->top('device', $from, $to, 3)->filter(fn ($row) => $row->value !== '');
        $this->devices = $devices->mapWithKeys(fn ($row) => [Format::value('device', $row->value) => $row->visitors / $devices->sum('visitors')])->all();
        $this->cities = $stats->top('city', $from, $to, 5)->filter(fn ($row) => $row->value !== '')->take(4)->pluck('visitors', 'value')->all();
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
            default => ($this->monthly ? 'Måneden' : 'Uka').' di på nett: '.Format::number($this->totals->visitors).' besøkende'
                .($count ? ' og '.Format::number($count).' kundevink' : ''),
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

    /** "Det er 18 % flere enn uka før. Torsdag var den travleste dagen, de fleste fant deg på Google, og nettsiden ga ni kundevink." */
    public function summary(): string
    {
        $sentences = [];
        $period = $this->monthly ? 'måneden' : 'uka';

        if ($this->before->visits === 0) {
            $sentences[] = "Dette er den første {$period} vi teller, så det er ingenting å sammenligne med ennå.";
        } elseif (! $this->unfinished) {
            // A part of a week says nothing next to a whole one.
            $change = $this->change('visitors');
            $sentences[] = $change['direction'] === 0
                ? "Det er like mange som {$period} før."
                : 'Det er '.($change['percent'] ? $change['amount'] : Format::words($change['difference'])).' '.($change['direction'] > 0 ? 'flere' : 'færre')." enn {$period} før.";
        }

        $parts = [];
        if ($day = $this->busiestDay()) {
            $parts[] = "{$day} var den travleste dagen";
        }
        $source = $this->sources[0] ?? null;
        if ($source && ! in_array($source['value'], ['', 'direct']) && $source['visitors'] > $this->totals->visitors / 2) {
            $parts[] = 'de fleste fant deg på '.$source['name'];
        }
        $leads = $this->totals->leads;
        if ($leads > 0) {
            $parts[] = 'nettsiden ga '.($leads === 1 ? 'ett' : Format::words($leads)).' kundevink';
        }
        if ($parts) {
            $last = array_pop($parts);
            $sentences[] = self::capitalise($parts ? implode(', ', $parts).', og '.$last : $last).'.';
        }
        if ($leads === 0) {
            $sentences[] = ($this->unfinished ? 'Det har ikke kommet noen kundevink så langt' : 'Det kom ingen kundevink '.$this->lastPeriod())
                .($this->recent ? ', men de siste fire ukene har det kommet '.($this->recent === 1 ? 'ett' : Format::words($this->recent)) : '').'.';
        }

        return implode(' ', $sentences);
    }

    /**
     * How a key figure moved from the period before. Small numbers are told as a count, since "50 % flere" of two says little.
     *
     * @param  'visitors'|'pageviews'|'leads'|'seconds'  $figure
     * @return array{direction: int, difference: int, percent: bool, amount: string, rest: string}|null null when there is nothing to compare with
     */
    public function change(string $figure): ?array
    {
        if ($this->unfinished || $this->before->visits === 0) {
            return null;
        }
        $earlier = $this->monthly ? 'måneden før' : 'uka før';
        $now = $figure === 'seconds' ? (int) round($this->totals->averageSeconds()) : $this->totals->$figure;
        $before = $figure === 'seconds' ? (int) round($this->before->averageSeconds()) : $this->before->$figure;
        $difference = abs($now - $before);
        $direction = $now <=> $before;
        $percent = $figure !== 'seconds' && $before >= 20;

        return ['direction' => $direction, 'difference' => $difference, 'percent' => $percent] + match (true) {
            $direction === 0 => ['amount' => '', 'rest' => ($figure === 'seconds' ? 'Like lenge som ' : 'Like mange som ').$earlier],
            $figure === 'seconds' => ['amount' => Format::duration($difference), 'rest' => ($direction > 0 ? 'lengre enn ' : 'kortere enn ').$earlier],
            $percent => ['amount' => Format::percent($difference / $before), 'rest' => 'fra '.Format::number($before).' '.$earlier],
            default => ['amount' => Format::number($difference).($direction > 0 ? ' flere' : ' færre'), 'rest' => 'enn '.$earlier],
        };
    }

    /** What stands under a key figure when there is nothing to compare with. */
    public function withoutComparison(): string
    {
        return match (true) {
            $this->before->visits === 0 => $this->monthly ? 'Første måned med tall' : 'Første uke med tall',
            default => $this->monthly ? 'Så langt denne måneden' : 'Så langt denne uka',
        };
    }

    /** The day with most visitors in a finished week, when one day stands out and there are enough visitors to say so. */
    public function busiestDay(): ?string
    {
        $most = max([0, ...array_map(fn (array $day) => (int) $day['visitors'], $this->days)]);
        $busiest = array_values(array_filter($this->days, fn (array $day) => $day['visitors'] === $most));

        return ! $this->unfinished && $this->totals->visitors >= 10 && count($busiest) === 1 ? self::capitalise($busiest[0]['name']) : null;
    }

    /**
     * @param  Collection<string, Totals>  $byDay
     * @return list<array{label: string, name: string, visitors: ?int, leads: int}>
     */
    private function week(Collection $byDay): array
    {
        $today = $this->site->today();

        return collect(CarbonPeriod::create($this->from, $this->to))->map(function (Carbon $day) use ($byDay, $today) {
            $totals = $byDay[$day->toDateString()] ?? new Totals;
            $name = $day->copy()->locale('nb')->isoFormat('dddd');

            return ['label' => self::capitalise(mb_substr($name, 0, 3)), 'name' => $name, 'visitors' => $day->gt($today) ? null : $totals->visitors, 'leads' => $totals->leads];
        })->all();
    }

    /** Why there are no visits. Only a site that has had some can have lost its tracking code. */
    public function noVisits(): string
    {
        return ! $this->unfinished && $this->site->first_hit_at?->lt($this->from)
            ? 'Hvis nettsiden er endret i det siste, kan sporingskoden ha falt ut. Da må den legges inn på nytt.'
            : 'Tallene kommer her når de første besøkene er registrert.';
    }

    public function sourceName(string $source): string
    {
        return $source === 'direct' ? 'Skrev adressen' : Format::value('referrer', $source);
    }

    private static function capitalise(string $text): string
    {
        return mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1);
    }
}
