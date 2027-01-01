<?php

namespace App\Search;

use App\Models\Site;
use App\Support\Period;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Reads the search terms we have copied. They come from Google and are never mixed with our own numbers. */
class SearchTerms
{
    private const SUMS = 'SUM(clicks) clicks, SUM(impressions) impressions, SUM(clicks) / NULLIF(SUM(impressions), 0) rate, SUM(position * impressions) / NULLIF(SUM(impressions), 0) position';

    public function __construct(private readonly Site $site, private readonly Period $period) {}

    /** @return array{total: object, named: int, rows: Collection, more: bool, newest: ?Carbon, lost: bool}|null null without a connection */
    public function overview(int $limit): ?array
    {
        $connection = $this->site->searchConnection;
        if ($connection?->property === null) {
            return null;
        }
        $rows = $this->top($limit + 1);
        $newest = DB::table('search_terms')->where('site_id', $this->site->id)->max('day');

        return [
            'total' => $this->query()->where('term', '')->selectRaw(self::SUMS)->first(),
            'named' => (int) $this->query()->where('term', '!=', '')->sum('clicks'),
            'rows' => $rows->take($limit),
            'more' => $rows->count() > $limit,
            'newest' => $newest ? Carbon::parse($newest)->locale('nb') : null,
            'lost' => $connection->lost_access_at !== null,
        ];
    }

    /** @return Collection<int, object{term: string, clicks: int, impressions: int, rate: float, position: float}> */
    public function top(int $limit): Collection
    {
        return $this->query()->where('term', '!=', '')->groupBy('term')->selectRaw('term, '.self::SUMS)
            ->orderByDesc('clicks')->orderByDesc('impressions')->orderBy('term')->limit($limit)->get();
    }

    /**
     * Clicks and impressions for one term over time.
     *
     * @return list<array{label: string, short: string, clicks: int, impressions: int}>
     */
    public function points(string $term): array
    {
        $days = $this->query()->where('term', $term)->get(['day', 'clicks', 'impressions'])->keyBy('day');
        // Google is behind, and days without numbers yet would look like days without searches.
        $newest = DB::table('search_terms')->where('site_id', $this->site->id)->max('day');
        $points = collect(range(0, $this->period->days() - 1))->filter(fn (int $offset) => $this->period->from->copy()->addDays($offset)->toDateString() <= $newest)->map(function (int $offset) use ($days) {
            $day = $this->period->from->copy()->addDays($offset)->locale('nb');
            $row = $days->get($day->toDateString());

            return ['label' => $day->isoFormat('dddd D. MMMM'), 'short' => $day->isoFormat('D. MMM'), 'clicks' => (int) $row?->clicks, 'impressions' => (int) $row?->impressions];
        });

        return ($this->period->bucket() !== 'week' ? $points : $points->chunk(7)->map(fn (Collection $week) => [
            'label' => 'uka fra '.$week->first()['label'],
            'short' => $week->first()['short'],
            'clicks' => $week->sum('clicks'),
            'impressions' => $week->sum('impressions'),
        ]))->values()->all();
    }

    private function query(): Builder
    {
        return DB::table('search_terms')->where('site_id', $this->site->id)
            ->whereBetween('day', [$this->period->from->toDateString(), $this->period->to->toDateString()]);
    }
}
