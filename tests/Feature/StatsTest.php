<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Stats\ActionRules;
use App\Stats\Dimension;
use App\Stats\Rollup;
use App\Stats\SiteStats;
use App\Support\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StatsTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-18 10:00:00');
        $this->site = Site::factory()->create(['first_hit_at' => '2026-11-10 08:00:00']);
    }

    private function visit(string $day, array $visit = [], array $pages = ['/'], array $actions = []): int
    {
        $row = $visit + ['site_id' => $this->site->id, 'day' => $day, 'hour' => 9, 'visitor' => md5(uniqid('', true)), 'started_at' => "$day 08:00:00", 'last_seen_at' => "$day 08:05:00",
            'pageviews' => count($pages), 'kundevink' => count(array_filter($actions)), 'seconds' => 60, 'source' => 'Google', 'device' => 'Mobil', 'entry_path' => $pages[0]];
        $id = DB::table('visits')->insertGetId($row);
        $base = ['site_id' => $row['site_id'], 'visit_id' => $id, 'day' => $day, 'hour' => 9, 'occurred_at' => "$day 08:00:00", 'path' => $pages[0]];
        foreach ($pages as $path) {
            DB::table('events')->insert(['kind' => 'pageview', 'path' => $path] + $base);
        }
        foreach ($actions as $name => $counts) {
            DB::table('events')->insert(['kind' => 'action', 'name' => $name, 'is_kundevink' => $counts, 'meta' => json_encode(['knapp' => "Om {$name}", 'plan' => 'Pro'])] + $base);
        }

        return $id;
    }

    private function snapshot(array $filters = []): array
    {
        $stats = new SiteStats($this->site->fresh(), $filters);
        [$from, $to] = [Carbon::parse('2026-11-12', 'Europe/Oslo'), Carbon::parse('2026-11-18', 'Europe/Oslo')];
        $result = ['total' => $stats->totals($from, $to), 'days' => $stats->byDay($from, $to)->sortKeys()->all()];
        foreach (array_keys(Dimension::LABELS) as $dimension) {
            $result[$dimension] = $stats->top($dimension, $from, $to)->all();
        }

        return $result;
    }

    private function someVisits(): void
    {
        $this->visit('2026-11-12', ['visitor' => 'a'], ['/', '/priser'], ['telefon' => true]);
        $this->visit('2026-11-12', ['visitor' => 'a', 'source' => 'Direkte'], ['/priser']);
        $this->visit('2026-11-14', ['source' => 'Facebook', 'device' => 'PC'], ['/kontakt'], ['skjema' => true, 'epost' => true, 'Lastet ned' => false]);
        $this->visit('2026-11-18', [], ['/']);
        $other = Site::factory()->create();
        $this->visit('2026-11-14', ['site_id' => $other->id]);
    }

    public function test_totals(): void
    {
        $this->someVisits();
        $total = $this->snapshot()['total'];

        $this->assertSame([3, 4, 2, 5, 3], [$total->visitors, $total->visits, $total->converted, $total->pageviews, $total->kundevink]);
        $this->assertSame(0.5, $total->rate());
    }

    public function test_numbers_are_the_same_before_and_after_the_nightly_job(): void
    {
        $this->someVisits();
        $before = $this->snapshot();
        app(Rollup::class)->catchUp($this->site);

        $this->assertSame('2026-11-17', $this->site->fresh()->rolled_through);
        $this->assertEquals($before, $this->snapshot());
        $this->assertDatabaseMissing('daily_stats', ['day' => '2026-11-18']);
    }

    public function test_daily_totals_survive_when_raw_visits_are_gone(): void
    {
        $this->someVisits();
        app(Rollup::class)->catchUp($this->site);
        $before = $this->snapshot();
        DB::table('visits')->where('day', '<', '2026-11-18')->delete();

        $this->assertEquals($before['total'], $this->snapshot()['total']);
    }

    public function test_the_nightly_job_waits_for_hits_that_are_not_processed(): void
    {
        $this->someVisits();
        DB::table('incoming_hits')->insert(['day' => '2026-11-14', 'payload' => '{}']);
        app(Rollup::class)->catchUp($this->site);

        $this->assertSame('2026-11-13', $this->site->fresh()->rolled_through);
    }

    public function test_filters(): void
    {
        $this->someVisits();
        app(Rollup::class)->catchUp($this->site);

        $this->assertSame(1, $this->snapshot(['henviser' => 'Facebook'])['total']->visits);
        $this->assertSame(2, $this->snapshot(['side' => '/priser'])['total']->visits);
        $this->assertSame(1, $this->snapshot(['kundevink' => 'telefon'])['total']->visits);
        $this->assertSame(0, $this->snapshot(['kundevink' => 'telefon', 'enhet' => 'PC'])['total']->visits);
        $this->assertSame(1, $this->snapshot(['hendelse' => 'Lastet ned'])['total']->visits);
    }

    public function test_a_filter_on_an_action_counts_only_that_action(): void
    {
        $this->someVisits();
        app(Rollup::class)->catchUp($this->site);
        $values = fn (array $result, string $dimension, string $sum) => array_column($result[$dimension], $sum, 'value');

        // The same visit has a form, an email click and a download.
        $form = $this->snapshot(['kundevink' => 'skjema']);
        $this->assertSame([1, 1, 1], [$form['total']->visits, $form['total']->converted, $form['total']->kundevink]);
        $this->assertSame(['skjema' => 1], $values($form, 'kundevink', 'actions'));
        $this->assertSame(['/kontakt' => 1], $values($form, 'side', 'kundevink'));
        $this->assertSame(['knapp=Om skjema' => 1, 'plan=Pro' => 1], $values($form, 'meta', 'kundevink'));
        $stats = new SiteStats($this->site, ['kundevink' => 'skjema']);
        $day = Carbon::parse('2026-11-14', 'Europe/Oslo');
        $this->assertSame(1, $stats->byHour($day)->sum('kundevink'));
        $this->assertSame(1, $stats->kundevink($day, $day)->count());

        $plan = $this->snapshot(['meta' => 'plan=Pro']);
        $this->assertSame([2, 3], [$plan['total']->visits, $plan['total']->kundevink]);
        $this->assertSame(['Lastet ned' => 1], $values($plan, 'hendelse', 'actions'));
        $this->assertSame(1, $this->snapshot(['meta' => 'knapp=Om epost'])['total']->kundevink);
        $this->assertSame(0, $this->snapshot(['meta' => 'knapp=Om epost', 'kundevink' => 'skjema'])['total']->visits);
        $this->assertSame(0, $this->snapshot(['meta' => 'a"b=1'])['total']->visits);
    }

    public function test_an_event_can_be_turned_into_a_kundevink_and_back(): void
    {
        $this->someVisits();
        $id = $this->visit('2026-11-15', [], ['/'], ['Lastet ned' => false]);
        DB::table('events')->insert(['site_id' => $this->site->id, 'visit_id' => $id, 'day' => '2026-11-15', 'hour' => 9, 'occurred_at' => '2026-11-15 09:00:00', 'kind' => 'action', 'name' => 'Lastet ned']);
        app(Rollup::class)->catchUp($this->site);

        app(ActionRules::class)->set($this->site->fresh(), 'Lastet ned', true);
        // Two downloads in one visit count once.
        $this->assertSame(5, $this->snapshot()['total']->kundevink);

        app(ActionRules::class)->set($this->site->fresh(), 'Lastet ned', false);
        $this->assertSame(3, $this->snapshot()['total']->kundevink);
    }

    public function test_periods(): void
    {
        $period = fn (array $query) => Period::fromRequest(Request::create('/', 'GET', $query), new Site);

        $this->assertSame(['2026-10-22', '2026-11-18', 28], [$period([])->from->toDateString(), $period([])->to->toDateString(), $period([])->days()]);
        $this->assertSame('2026-10-21', $period([])->previous()->to->toDateString());
        $this->assertSame('2026-11-18', $period(['fra' => '2026-11-01', 'til' => '2030-01-01'])->to->toDateString());
        $this->assertSame('4u', $period(['fra' => '2026-02-31', 'til' => 'tull'])->preset);
        $this->assertNull($period(['mot' => 'ingen'])->previous());
        // Across the change from summer time.
        $this->assertSame(7, $period(['fra' => '2026-10-20', 'til' => '2026-10-26'])->days());
    }
}
