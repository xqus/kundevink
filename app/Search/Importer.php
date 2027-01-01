<?php

namespace App\Search;

use App\Models\SearchConnection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Copies search terms from Google, so that the dashboard is quick and the history grows past Google's 16 months. */
class Importer
{
    private const FIRST_DAYS = 28;

    private const HISTORY_MONTHS = 16;

    private const HISTORY_DAYS_AT_A_TIME = 120;

    /** Google adjusts the newest days for a few days. */
    private const UNSETTLED_DAYS = 5;

    private const REFRESH_HOURS = 6;

    public function __construct(private readonly SearchConsole $google) {}

    /** The newest days. The first time it is four weeks, so that there is something to see at once. */
    public function latest(SearchConnection $connection): void
    {
        $this->alone($connection, function () use ($connection) {
            $today = self::today();
            $from = $connection->fetched_at === null
                ? $today->copy()->subDays(self::FIRST_DAYS - 1)
                : Carbon::parse($connection->fetched_at, 'UTC')->timezone($today->timezone)->startOfDay()->subDays(self::UNSETTLED_DAYS)->max(self::limit());
            $this->fetch($connection, $from, $today);
            $connection->oldest_day ??= $from->toDateString();
            $connection->fetched_at = now();
            $connection->save();
        });
    }

    /** What is due now: new days a few times a day, and a piece of the history until all of it is here. */
    public function catchUp(SearchConnection $connection): void
    {
        if ($connection->fetched_at === null || $connection->fetched_at->lte(now()->subHours(self::REFRESH_HOURS))) {
            $this->latest($connection);
        }

        $this->alone($connection, function () use ($connection) {
            $limit = self::limit();
            if ($connection->oldest_day === null || $connection->oldest_day->toDateString() <= $limit->toDateString()) {
                return;
            }
            $to = Carbon::parse($connection->oldest_day->toDateString(), $limit->timezone)->subDay();
            $from = $to->copy()->subDays(self::HISTORY_DAYS_AT_A_TIME - 1)->max($limit);
            $this->fetch($connection, $from, $to);
            $connection->update(['oldest_day' => $from->toDateString()]);
        });
    }

    private function fetch(SearchConnection $connection, Carbon $from, Carbon $to): void
    {
        $token = $this->google->accessToken($connection);
        $totals = $this->google->totals($token, $connection->property, $from->toDateString(), $to->toDateString());
        $days = [];
        for ($day = $to->copy(); $day->gte($from); $day->subDay()) {
            $days[] = $day->toDateString();
        }

        // Days without a total have nothing to ask for. They are emptied only if Google had numbers before.
        DB::table('search_terms')->where('site_id', $connection->site_id)->whereIn('day', array_diff($days, array_keys($totals)))->delete();

        foreach (array_chunk(array_values(array_filter($days, fn (string $day) => isset($totals[$day]))), 10) as $chunk) {
            foreach ($this->google->terms($token, $connection->property, $chunk) as $day => $terms) {
                $this->store($connection, $day, $totals[$day], $terms);
            }
        }
    }

    private function store(SearchConnection $connection, string $day, array $total, array $terms): void
    {
        $rows = ['' => $total];
        foreach ($terms as $term => $numbers) {
            // Very long searches are cut, and two of them may then look the same. Keep the first, which has most clicks.
            $term = trim(mb_substr(trim((string) $term), 0, 255));
            $rows[$term] ??= $numbers;
        }

        DB::transaction(function () use ($connection, $day, $rows) {
            DB::table('search_terms')->where(['site_id' => $connection->site_id, 'day' => $day])->delete();
            foreach (array_chunk($rows, 500, true) as $chunk) {
                DB::table('search_terms')->insert(array_map(fn ($term, array $numbers) => [
                    'site_id' => $connection->site_id, 'day' => $day, 'term' => (string) $term,
                ] + $numbers, array_keys($chunk), $chunk));
            }
        });
    }

    /** One fetch at a time for each site. The other one is skipped, because the first does the same job. */
    private function alone(SearchConnection $connection, callable $work): void
    {
        Cache::lock("search-terms:{$connection->site_id}", 600)->get(function () use ($connection, $work) {
            // The owner may have disconnected or chosen another property since this was loaded.
            $fresh = $connection->fresh();
            if ($fresh?->property === null) {
                return;
            }
            $connection->setRawAttributes($fresh->getAttributes(), true);
            $work();
        });
    }

    /** Google's days follow the clock in California. */
    private static function today(): Carbon
    {
        return now('America/Los_Angeles')->startOfDay();
    }

    private static function limit(): Carbon
    {
        return self::today()->subMonthsNoOverflow(self::HISTORY_MONTHS);
    }
}
