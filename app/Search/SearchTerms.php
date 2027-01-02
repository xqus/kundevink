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
     * One term over time. Without impressions there is no position, and days Google has not delivered yet are not known.
     *
     * @return list<array{label: string, short: string, known: bool, clicks: int, impressions: int, position: ?float}>
     */
    public function points(string $term): array
    {
        $days = $this->query()->where('term', $term)->get(['day', 'clicks', 'impressions', 'position'])->keyBy('day');
        $newest = DB::table('search_terms')->where('site_id', $this->site->id)->max('day');
        $from = $this->period->from;

        return array_map(function (array $point) use ($from, $days, $newest) {
            $rows = collect(range(0, $point['length'] - 1))->map(fn (int $day) => $days->get($from->copy()->addDays($point['offset'] + $day)->toDateString()))->filter();
            $impressions = (int) $rows->sum('impressions');

            return [
                'label' => $point['label'],
                'short' => $point['short'],
                'known' => $from->copy()->addDays($point['offset'])->toDateString() <= $newest,
                'clicks' => (int) $rows->sum('clicks'),
                'impressions' => $impressions,
                'position' => $impressions ? $rows->sum(fn (object $row) => $row->position * $row->impressions) / $impressions : null,
            ];
        }, $this->period->points());
    }

    private function query(): Builder
    {
        return DB::table('search_terms')->where('site_id', $this->site->id)
            ->whereBetween('day', [$this->period->from->toDateString(), $this->period->to->toDateString()]);
    }
}
