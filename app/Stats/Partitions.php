<?php

namespace App\Stats;

use App\Models\Site;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** One partition per day, so that old visits can be dropped at once. */
class Partitions
{
    private const TABLES = ['visits', 'events'];

    private const DAYS_AHEAD = 14;

    /** Makes room for the coming days. */
    public function extend(): void
    {
        $last = now()->addDays(self::DAYS_AHEAD);

        foreach (self::TABLES as $table) {
            $ends = array_keys($this->partitions($table));
            // The first partition also takes in everything that came before it.
            $day = $ends ? Carbon::parse(max($ends)) : Carbon::parse(Site::earliestToday());

            $new = [];
            for (; $day->toDateString() <= $last->toDateString(); $day->addDay()) {
                $new[] = sprintf("PARTITION p%s VALUES LESS THAN ('%s')", $day->format('Ymd'), $day->copy()->addDay()->toDateString());
            }
            if ($new) {
                $new[] = 'PARTITION pfuture VALUES LESS THAN (MAXVALUE)';
                DB::statement("ALTER TABLE {$table} REORGANIZE PARTITION pfuture INTO (".implode(', ', $new).')');
            }
        }
    }

    /** Deletes raw visits older than the retention limit. */
    public function prune(): void
    {
        $keepFrom = Carbon::parse(Site::earliestToday())->subDays(config('kundevink.retention_days') - 1)->toDateString();
        // Never delete a day that some site has not saved totals for.
        $unsaved = DB::table('sites')->whereNotNull('first_hit_at')->selectRaw('min(coalesce(rolled_through, date_sub(date(first_hit_at), interval 1 day))) as day')->value('day');
        if ($unsaved !== null) {
            $keepFrom = min($keepFrom, Carbon::parse($unsaved)->addDay()->toDateString());
        }

        foreach (self::TABLES as $table) {
            foreach ($this->partitions($table) as $end => $name) {
                if ($end <= $keepFrom) {
                    DB::statement("ALTER TABLE {$table} DROP PARTITION {$name}");
                }
            }
            DB::table($table)->where('day', '<', $keepFrom)->delete();
        }
        // Hits that could not be processed never became a visit, but hold the same information.
        DB::table('incoming_hits')->whereNotNull('failed_at')->where('day', '<', $keepFrom)->delete();
    }

    /** @return array<string, string> first day after the partition => name */
    private function partitions(string $table): array
    {
        return DB::table('information_schema.partitions')
            ->whereRaw('table_schema = database()')->where('table_name', $table)
            ->where('partition_name', '!=', 'pfuture')
            ->orderBy('partition_ordinal_position')
            ->selectRaw("partition_name as name, trim(both '''' from partition_description) as ends")
            ->pluck('name', 'ends')->all();
    }
}
