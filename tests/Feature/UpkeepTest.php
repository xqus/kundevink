<?php

namespace Tests\Feature;

use App\Models\Site;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Changing partitions commits on its own, so this test rebuilds the database instead of rolling back. */
class UpkeepTest extends TestCase
{
    use DatabaseMigrations;

    public function test_expired_cache_rows_are_deleted_since_their_keys_have_the_visitor_hash(): void
    {
        DB::table('cache')->insert([
            ['key' => 'hits:old', 'value' => 'i:1;', 'expiration' => now()->subMinute()->getTimestamp()],
            ['key' => 'hits:new', 'value' => 'i:1;', 'expiration' => now()->addMinute()->getTimestamp()],
        ]);

        $this->artisan('stats:maintain')->assertSuccessful();

        $this->assertSame(['hits:new'], DB::table('cache')->pluck('key')->all());
    }

    public function test_old_visits_are_deleted_and_totals_are_kept(): void
    {
        $this->travelTo('2026-06-01 10:00:00');
        $site = Site::factory()->create(['first_hit_at' => now()]);
        $visit = fn (string $day) => DB::table('visits')->insert(['site_id' => $site->id, 'day' => $day, 'hour' => 9, 'visitor' => 'a', 'started_at' => $day, 'last_seen_at' => $day, 'pageviews' => 1]);
        $this->artisan('stats:maintain')->assertSuccessful();
        $visit('2026-06-01');
        DB::table('daily_salts')->insert(['day' => '2026-06-01', 'salt' => 'x']);

        $this->travelTo('2026-06-02 10:00:00');
        $this->artisan('stats:maintain')->assertSuccessful();
        $visit('2026-06-02');
        foreach (['2026-06-01', '2026-06-02'] as $day) {
            DB::table('incoming_hits')->insert(['day' => $day, 'payload' => '{}', 'failed_at' => now()]);
        }
        $this->assertDatabaseCount('visits', 2);
        $this->assertDatabaseCount('daily_salts', 0);
        $this->assertGreaterThan(10, DB::table('information_schema.partitions')->whereRaw('table_schema = database()')->where('table_name', 'visits')->count());

        // Ninety days including today: 2 June is still kept, 1 June is not.
        $this->travelTo('2026-08-30 10:00:00');
        $this->artisan('stats:maintain')->assertSuccessful();
        $this->assertSame(['2026-06-02'], DB::table('visits')->pluck('day')->all());
        $this->assertSame(['2026-06-02'], DB::table('incoming_hits')->pluck('day')->all());
        $this->assertDatabaseHas('daily_stats', ['day' => '2026-06-01', 'dimension' => 'total', 'visits' => 1]);
        // Servers may still call the name from before.
        $this->artisan('kundevink:vedlikehold')->assertSuccessful();
    }
}
