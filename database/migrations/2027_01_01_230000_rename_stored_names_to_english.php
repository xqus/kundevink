<?php

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Columns and stored values had Norwegian names. The words are written out here, so that this never changes with the code. */
return new class extends Migration
{
    private const COLUMNS = [['visits', 'kundevink', 'leads'], ['daily_stats', 'kundevink', 'leads'], ['events', 'is_kundevink', 'is_lead'], ['action_rules', 'is_kundevink', 'is_lead']];

    private const DIMENSIONS = [
        'alt' => 'total', 'side' => 'page', 'inngang' => 'entry', 'utgang' => 'exit', 'henviser' => 'referrer', 'kanal' => 'channel',
        'kilde' => 'source', 'kampanje' => 'campaign', 'kundevink' => 'lead', 'hendelse' => 'event', 'by' => 'city',
        'land' => 'country', 'sprak' => 'language', 'enhet' => 'device', 'nettleser' => 'browser',
    ];

    private const ACTIONS = ['telefon' => 'phone', 'epost' => 'email', 'skjema' => 'form', 'Annet' => 'other'];

    /** Column in visits => [its dimension, the names]. */
    private const VISITS = [
        'source' => ['referrer', ['Direkte' => 'direct', 'E-post' => 'email']],
        'channel' => ['channel', [
            'Direkte' => 'direct', 'E-post' => 'email', 'KI-assistenter' => 'ai', 'Søk' => 'search', 'Sosiale medier' => 'social',
            'Kataloger' => 'directory', 'Annonser' => 'ads', 'Andre nettsteder' => 'website',
        ]],
        'device' => ['device', ['PC' => 'desktop', 'Mobil' => 'mobile', 'Nettbrett' => 'tablet']],
        'browser' => ['browser', ['Facebook-appen' => 'Facebook app', 'Instagram-appen' => 'Instagram app']],
    ];

    private const META = ['plassering' => 'placement', 'knapp' => 'button'];

    private const PUBLIC_PARTS = [
        'sidevisninger' => 'pageviews', 'besok' => 'visits', 'tid' => 'time', 'sider' => 'pages', 'henvisere' => 'referrers',
        'steder' => 'places', 'enheter' => 'devices', 'kundevink' => 'leads',
    ];

    /** What our own pages send when someone signs in or registers. */
    private const OWN_ACTIONS = ['Logget inn' => 'Logged in', 'Opprettet konto' => 'Created account'];

    public function up(): void
    {
        $lock = $this->holdOlderRelease();
        try {
            $this->rename(fn (array $names) => $names, 'utenfor', 'outside');
        } catch (Throwable $error) {
            // Nothing is changed, so the older release can go on.
            $lock->release();
            throw $error;
        }
        foreach (self::COLUMNS as [$table, $old, $new]) {
            $this->column($table, $old, $new);
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as [$table, $old, $new]) {
            $this->column($table, $new, $old);
        }
        $this->rename(array_flip(...), 'outside', 'utenfor');
    }

    /**
     * The release before this one keeps running until the new one is activated, and for up to a minute after. It would
     * mark every waiting hit as failed once the columns have new names. It uses this lock, and the new one another.
     */
    private function holdOlderRelease(): Lock
    {
        $store = config('cache.stores.'.config('cache.default'));
        $prefix = config('cache.prefix') === 'cache-' ? 'kundevink-cache-' : config('cache.prefix');
        $lock = Cache::build(['prefix' => $prefix] + $store)->lock('treff-behandling', 900);
        // Not released when all goes well. It runs out by itself. When it cannot be had, the deploy stops here, before anything is changed.
        $lock->block(60);

        return $lock;
    }

    /** Safe to run again if it was stopped halfway. */
    private function column(string $table, string $from, string $to): void
    {
        if (Schema::hasColumn($table, $from)) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->renameColumn($from, $to));
        }
    }

    /** @param  callable(array<string, string>): array<string, string>  $direction */
    private function rename(callable $direction, string $outsideFrom, string $outsideTo): void
    {
        // Every daily row is moved from its first dimension, so look for both names of it.
        $dimensions = fn (string $new): array => [$new, array_flip(self::DIMENSIONS)[$new] ?? $new];

        DB::transaction(function () use ($direction, $outsideFrom, $outsideTo, $dimensions) {
            $this->actions($direction(self::ACTIONS), $dimensions);
            if ($own = DB::table('sites')->where('public_id', 'cela7hxpo2cn')->value('id')) {
                $this->actions($direction(self::OWN_ACTIONS), $dimensions, $own);
            }

            foreach (self::VISITS as $column => [$dimension, $names]) {
                foreach ($direction($names) as $from => $to) {
                    DB::table('visits')->where($column, $from)->update([$column => $to]);
                    $this->moveDaily('dimension in (?, ?) and value = ?', [...$dimensions($dimension), $from], 'dimension', '?', [$to]);
                }
            }

            foreach ($direction(self::META) as $from => $to) {
                DB::update("update events set meta = json_remove(json_set(meta, '$.{$to}', json_extract(meta, '$.{$from}')), '$.{$from}')
                    where meta is not null and json_contains_path(meta, 'one', '$.{$from}')");
                $this->moveDaily("dimension = 'meta' and value like ?", [$from.'=%'], 'dimension', 'concat(?, substring(value, ?))', [$to, strlen($from) + 1]);
            }
            $place = $direction(['plassering' => 'placement'])['plassering'] ?? 'plassering';
            DB::update("update events set meta = json_set(meta, '$.{$place}', ?) where meta is not null and json_unquote(json_extract(meta, '$.{$place}')) = ?", [$outsideTo, $outsideFrom]);
            $this->moveDaily("dimension = 'meta' and value = ?", ["{$place}={$outsideFrom}"], 'dimension', '?', ["{$place}={$outsideTo}"]);

            foreach ($direction(self::DIMENSIONS) as $from => $to) {
                $this->moveDaily('dimension = ?', [$from], '?', 'value', [$to]);
            }

            $parts = $direction(self::PUBLIC_PARTS);
            foreach (DB::table('sites')->whereNotNull('public_parts')->pluck('public_parts', 'id') as $id => $json) {
                DB::table('sites')->where('id', $id)->update(['public_parts' => json_encode(array_map(fn ($part) => $parts[$part] ?? $part, json_decode($json, true) ?? []))]);
            }
        });
    }

    /** @param  array<string, string>  $names */
    private function actions(array $names, callable $dimensions, ?int $site = null): void
    {
        $only = $site === null ? '' : ' and site_id = '.$site;
        foreach ($names as $from => $to) {
            DB::update("update events set name = ? where kind = 'action' and name = ?{$only}", [$to, $from]);
            // A site can have a rule for both names. Then the one for the new name is kept.
            DB::update("update ignore action_rules set name = ? where name = ?{$only}", [$to, $from]);
            DB::delete("delete from action_rules where name = ?{$only}", [$from]);
            $this->moveDaily('dimension in (?, ?, ?, ?) and value = ?'.$only, [...$dimensions('lead'), ...$dimensions('event'), $from], 'dimension', '?', [$to]);
        }
    }

    /** Gives daily rows another dimension or value. Two rows that end up with the same name are added together. */
    private function moveDaily(string $where, array $whereBindings, string $dimension, string $value, array $bindings): void
    {
        $sums = ['visitors', 'visits', 'converted', 'pageviews', Schema::hasColumn('daily_stats', 'leads') ? 'leads' : 'kundevink', 'seconds', 'actions'];
        $columns = implode(', ', $sums);
        $add = implode(', ', array_map(fn (string $sum) => "{$sum} = daily_stats.{$sum} + moved.{$sum}", $sums));

        DB::insert("insert into daily_stats (site_id, dimension, day, value, {$columns})
            select * from (select site_id, {$dimension} as dimension, day, {$value} as value, {$columns} from daily_stats where {$where}) as moved
            on duplicate key update {$add}", [...$bindings, ...$whereBindings]);
        DB::delete("delete from daily_stats where {$where}", $whereBindings);
    }
};
