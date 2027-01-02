<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use App\Stats\ActionRules;
use App\Stats\Chart;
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
            'pageviews' => count($pages), 'leads' => count(array_filter($actions)), 'seconds' => 60, 'source' => 'Google', 'device' => 'mobile', 'entry_path' => $pages[0]];
        $id = DB::table('visits')->insertGetId($row);
        $base = ['site_id' => $row['site_id'], 'visit_id' => $id, 'day' => $day, 'hour' => 9, 'occurred_at' => "$day 08:00:00", 'path' => $pages[0]];
        foreach ($pages as $path) {
            DB::table('events')->insert(['kind' => 'pageview', 'path' => $path] + $base);
        }
        foreach ($actions as $name => $counts) {
            DB::table('events')->insert(['kind' => 'action', 'name' => $name, 'is_lead' => $counts, 'meta' => json_encode(['button' => "Om {$name}", 'plan' => 'Pro'])] + $base);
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
        $this->visit('2026-11-12', ['visitor' => 'a'], ['/', '/priser'], ['phone' => true]);
        $this->visit('2026-11-12', ['visitor' => 'a', 'source' => 'direct'], ['/priser']);
        $this->visit('2026-11-14', ['source' => 'Facebook', 'device' => 'desktop'], ['/kontakt'], ['form' => true, 'email' => true, 'Lastet ned' => false]);
        $this->visit('2026-11-18', [], ['/']);
        $other = Site::factory()->create();
        $this->visit('2026-11-14', ['site_id' => $other->id]);
    }

    public function test_totals(): void
    {
        $this->someVisits();
        $total = $this->snapshot()['total'];

        $this->assertSame([3, 4, 2, 5, 3], [$total->visitors, $total->visits, $total->converted, $total->pageviews, $total->leads]);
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

        $this->assertSame(1, $this->snapshot(['referrer' => 'Facebook'])['total']->visits);
        $this->assertSame(2, $this->snapshot(['page' => '/priser'])['total']->visits);
        $this->assertSame(1, $this->snapshot(['lead' => 'phone'])['total']->visits);
        $this->assertSame(0, $this->snapshot(['lead' => 'phone', 'device' => 'desktop'])['total']->visits);
        $this->assertSame(1, $this->snapshot(['event' => 'Lastet ned'])['total']->visits);
    }

    public function test_a_filter_can_leave_out_a_value_or_look_for_a_part_of_it(): void
    {
        $this->visit('2026-11-16', ['source' => 'Google', 'visitor' => 'a'], ['/help/start', '/priser'], ['form' => true, 'phone' => true]);
        $this->visit('2026-11-16', ['source' => 'direct', 'visitor' => 'b', 'city' => 'Ås'], ['/priser', '/Help/filter'], ['form' => true, 'Lastet ned 100%' => false]);
        $this->visit('2026-11-16', ['source' => 'kart.google.no', 'visitor' => 'c', 'device' => 'desktop'], ['/']);
        app(Rollup::class)->catchUp($this->site);
        $visitors = function (array $filters): string {
            $day = Carbon::parse('2026-11-16', 'Europe/Oslo');

            return (new SiteStats($this->site->fresh(), $filters))->visits($day, $day)->pluck('visitor')->sort()->implode('');
        };

        // "Not" is about the whole visit, not about the other pages in it.
        $this->assertSame('c', $visitors(['page' => ['not' => '/priser']]));
        $this->assertSame('ab', $visitors(['page' => ['contains' => '/help']]));
        $this->assertSame('c', $visitors(['page' => ['excludes' => '/help']]));
        $this->assertSame('ac', $visitors(['referrer' => ['contains' => 'GOOGLE']]));
        $this->assertSame('b', $visitors(['referrer' => ['excludes' => 'google']]));
        $this->assertSame('c', $visitors(['device' => ['not' => 'mobile']]));
        $this->assertSame('ac', $visitors(['city' => ['not' => 'Ås']]));
        $this->assertSame('', $visitors(['city' => ['contains' => 'as']]));
        $this->assertSame('bc', $visitors(['lead' => ['not' => 'phone']]));
        $this->assertSame('b', $visitors(['event' => ['contains' => '0%']]));
        $this->assertSame('', $visitors(['event' => ['contains' => '1_0']]));
        $this->assertSame('ab', $visitors(['meta' => ['contains' => 'button=om FORM']]));
        $this->assertSame('c', $visitors(['meta' => ['not' => 'plan=Pro']]));
        $this->assertSame('b', $visitors(['page' => ['contains' => '/help'], 'lead' => ['not' => 'phone']]));
        // People write the words they see.
        $this->assertSame('b', $visitors(['referrer' => ['contains' => 'direkte']]));
        $this->assertSame('a', $visitors(['lead' => ['contains' => 'telefon']]));

        // A part picks what to count, as the whole name does. Leaving something out does not.
        $this->assertSame(1, $this->snapshot(['lead' => ['contains' => 'telefon']])['total']->leads);
        $this->assertSame([1, ['form' => 1]], [$this->snapshot(['lead' => ['not' => 'phone']])['total']->leads, array_column($this->snapshot(['lead' => ['not' => 'phone']])['lead'], 'actions', 'value')]);

        // The graph behind a row follows the filter on the same dimension.
        $day = Carbon::parse('2026-11-16', 'Europe/Oslo');
        $stats = new SiteStats($this->site->fresh(), ['page' => ['excludes' => '/help']]);
        $this->assertSame(0, $stats->rowByDay('page', '/priser', $day, $day)->sum());
        $this->assertSame(0, $stats->rowByHour('page', '/priser', $day, $day)->sum());
    }

    public function test_a_filter_on_an_action_counts_only_that_action(): void
    {
        $this->someVisits();
        app(Rollup::class)->catchUp($this->site);
        $values = fn (array $result, string $dimension, string $sum) => array_column($result[$dimension], $sum, 'value');

        // The same visit has a form, an email click and a download.
        $form = $this->snapshot(['lead' => 'form']);
        $this->assertSame([1, 1, 1], [$form['total']->visits, $form['total']->converted, $form['total']->leads]);
        $this->assertSame(['form' => 1], $values($form, 'lead', 'actions'));
        $this->assertSame(['/kontakt' => 1], $values($form, 'page', 'leads'));
        $this->assertSame(['button=Om form' => 1, 'plan=Pro' => 1], $values($form, 'meta', 'leads'));
        $stats = new SiteStats($this->site, ['lead' => 'form']);
        $day = Carbon::parse('2026-11-14', 'Europe/Oslo');
        $this->assertSame(1, $stats->byHour($day, $day)->sum('leads'));
        $this->assertSame(1, $stats->leads($day, $day)->count());

        $plan = $this->snapshot(['meta' => 'plan=Pro']);
        $this->assertSame([2, 3], [$plan['total']->visits, $plan['total']->leads]);
        $this->assertSame(['Lastet ned' => 1], $values($plan, 'event', 'actions'));
        $this->assertSame(1, $this->snapshot(['meta' => 'button=Om email'])['total']->leads);
        $this->assertSame(0, $this->snapshot(['meta' => 'button=Om email', 'lead' => 'form'])['total']->visits);
        $this->assertSame(0, $this->snapshot(['meta' => 'a"b=1'])['total']->visits);
    }

    public function test_an_event_can_be_turned_into_a_lead_and_back(): void
    {
        $this->someVisits();
        $id = $this->visit('2026-11-15', [], ['/'], ['Lastet ned' => false]);
        DB::table('events')->insert(['site_id' => $this->site->id, 'visit_id' => $id, 'day' => '2026-11-15', 'hour' => 9, 'occurred_at' => '2026-11-15 09:00:00', 'kind' => 'action', 'name' => 'Lastet ned']);
        app(Rollup::class)->catchUp($this->site);

        app(ActionRules::class)->set($this->site->fresh(), 'Lastet ned', true);
        // Two downloads in one visit count once, and the second is not another event either.
        $this->assertSame(5, $this->snapshot()['total']->leads);
        $this->assertSame([], $this->snapshot()['event']);

        app(ActionRules::class)->set($this->site->fresh(), 'Lastet ned', false);
        $this->assertSame(3, $this->snapshot()['total']->leads);
        $this->assertSame(3, $this->snapshot()['event'][0]->actions);
    }

    public function test_periods(): void
    {
        $period = fn (array $query) => Period::fromRequest(Request::create('/', 'GET', $query), new Site);

        $this->assertSame(['2026-10-22', '2026-11-18', 28], [$period([])->from->toDateString(), $period([])->to->toDateString(), $period([])->days()]);
        $this->assertSame('2026-10-21', $period([])->previous()->to->toDateString());
        $this->assertSame('2026-11-18', $period(['from' => '2026-11-01', 'to' => '2030-01-01'])->to->toDateString());
        $this->assertSame('4w', $period(['from' => '2026-02-31', 'to' => 'tull'])->preset);
        $this->assertNull($period(['compare' => 'none'])->previous());
        // Across the change from summer time.
        $this->assertSame(7, $period(['from' => '2026-10-20', 'to' => '2026-10-26'])->days());
    }

    public function test_the_previous_period_can_match_weekdays(): void
    {
        $previous = function (array $query) {
            $period = Period::fromRequest(Request::create('/', 'GET', $query), new Site)->previous();

            return [$period->from->toDateString(), $period->to->toDateString()];
        };
        $own = ['from' => '2026-11-10', 'to' => '2026-11-18'];

        // Nine days are compared with nine days two weeks earlier, or with the nine days before.
        $this->assertSame(['2026-10-27', '2026-11-04'], $previous($own));
        $this->assertSame(['2026-11-01', '2026-11-09'], $previous($own + ['weekdays' => '0']));
        $this->assertSame(['2026-11-05', '2026-11-11'], $previous(['period' => '7d']));
        $this->assertSame($previous(['period' => '4w']), $previous(['period' => '4w', 'weekdays' => '0']));
        $this->assertSame(['2025-11-11', '2025-11-19'], $previous($own + ['compare' => 'last-year']));
        $this->assertSame(['2025-11-10', '2025-11-18'], $previous($own + ['compare' => 'last-year', 'weekdays' => '0']));
        // A month is compared with the month before, and never with itself.
        $this->assertSame(['2026-10-01', '2026-10-18'], $previous(['period' => 'month', 'weekdays' => '0']));
        $this->assertSame(['2026-08-31', '2026-09-30'], $previous(['period' => 'last-month', 'weekdays' => '0']));
    }

    public function test_the_steps_in_the_chart_follow_the_period(): void
    {
        $period = fn (array $query) => Period::fromRequest(Request::create('/', 'GET', $query), new Site);
        $year = ['from' => '2025-11-19', 'to' => '2026-11-18'];

        $this->assertSame('week', $period($year)->bucket());
        $months = $period($year + ['step' => 'month'])->points();
        $this->assertSame([13, 12, 31, 'november 2025'], [count($months), $months[0]['length'], $months[1]['length'], $months[0]['label']]);
        $this->assertSame([43, 322], array_column($period($year + ['step' => 'year'])->points(), 'length'));
        // A step that does not suit the period is ignored.
        $this->assertSame('day', $period(['period' => '7d', 'step' => 'year'])->bucket());
        $this->assertSame('hour', $period(['period' => 'today', 'step' => 'week'])->bucket());
        $this->assertSame(['from' => '2026-09-01', 'to' => '2026-09-30'], $period(['period' => 'last-month'])->step(-1));
    }

    public function test_the_last_hour_counts_only_what_happened_in_it(): void
    {
        // Started before the hour, and went on into it.
        $long = $this->visit('2026-11-18', ['started_at' => '2026-11-18 08:50:00', 'last_seen_at' => '2026-11-18 09:30:00'], ['/', '/priser'], ['phone' => true]);
        DB::table('events')->where('visit_id', $long)->where('path', '/')->where('kind', 'pageview')->update(['occurred_at' => '2026-11-18 08:50:00']);
        DB::table('events')->where('visit_id', $long)->where('path', '/priser')->update(['occurred_at' => '2026-11-18 09:30:00']);
        DB::table('events')->where('visit_id', $long)->where('kind', 'action')->update(['occurred_at' => '2026-11-18 09:31:00']);
        $this->visit('2026-11-18', ['started_at' => '2026-11-18 08:10:00', 'last_seen_at' => '2026-11-18 08:12:00']);

        $this->travelTo('2026-11-18 10:02:00');
        $period = Period::fromRequest(Request::create('/', 'GET', ['period' => 'hour']), $this->site);
        $stats = (new SiteStats($this->site))->within($period);
        $total = $stats->totals($period->from, $period->to);
        $this->assertSame([1, 1, 1, 1], [$total->visitors, $total->visits, $total->pageviews, $total->leads]);
        $this->assertSame(['/priser'], $stats->top('page', $period->from, $period->to)->where('pageviews', '>', 0)->pluck('value')->all());

        $chart = (new Chart($this->site, $stats, $period))->data();
        $this->assertCount(12, $chart['points']);
        $this->assertSame('Kl. 10.05–10.10', $chart['points'][0]['label']);
        $this->assertSame([5 => 1], array_filter(array_column($chart['points'], 'leads')));
        $this->assertSame('1', $chart['metrics'][0]['total']);
    }

    public function test_all_time_starts_with_the_first_numbers(): void
    {
        $this->someVisits();
        app(Rollup::class)->catchUp($this->site);
        $period = Period::fromRequest(Request::create('/', 'GET', ['period' => 'all']), $this->site->fresh());

        $this->assertSame('2026-11-12', $period->from->toDateString());
        $this->assertNull($period->previous());
    }

    public function test_the_choice_of_weekdays_is_remembered(): void
    {
        $user = User::factory()->create(['account_id' => $this->site->account_id])->fresh();
        $this->actingAs($user)->patch(route('account.weekdays'), ['match_weekdays' => '0'])->assertRedirect();

        $this->assertFalse($user->fresh()->match_weekdays);
        $this->get(route('dashboard', $this->site).'?period=hour')->assertOk();
        $this->get(route('dashboard', $this->site).'?period=all&step=week')->assertOk();
    }

    public function test_a_country_opens_with_its_cities(): void
    {
        $this->visit('2026-11-12', ['country' => 'NO', 'city' => 'Bergen'], ['/'], ['phone' => true]);
        $this->visit('2026-11-14', ['country' => 'NO', 'city' => 'Bergen']);
        $this->visit('2026-11-18', ['country' => 'NO']);
        $this->visit('2026-11-14', ['country' => 'US', 'city' => 'Bergen']);
        $cities = fn () => (new SiteStats($this->site->fresh()))->cities('NO', Carbon::parse('2026-11-12', 'Europe/Oslo'), Carbon::parse('2026-11-18', 'Europe/Oslo'))
            ->map(fn ($row) => [$row->value, (int) $row->visitors, (int) $row->leads])->all();

        $this->assertSame([['Bergen', 2, 1], ['', 1, 0]], $cities());
        app(Rollup::class)->catchUp($this->site);
        $this->assertSame([['Bergen', 2, 1], ['', 1, 0]], $cities());

        $this->actingAs(User::factory()->create(['account_id' => $this->site->account_id])->fresh());
        $country = ['site' => $this->site, 'dimension' => 'country', 'period' => '30d'];
        $dashboard = fn (array $filter) => e(route('dashboard', ['site' => $this->site, 'filter' => $filter, 'period' => '30d']));
        $this->get(route('dashboard', [$this->site, 'period' => '30d']))->assertOk()
            ->assertSee(e(route('dashboard', ['site' => $this->site, 'period' => '30d', 'filter' => ['country' => 'NO']])), false)->assertDontSee('pane-city');
        $this->get(route('details', $country + ['row' => 'NO']))->assertOk()
            ->assertSee($dashboard(['country' => 'NO', 'city' => 'Bergen']), false)
            ->assertSee('Ukjent by');

        // The same name in another country is another city.
        $this->assertSame(1, $this->snapshot(['country' => 'US', 'city' => 'Bergen'])['total']->visits);
    }

    public function test_days_from_before_cities_were_kept_by_country_are_filled_in(): void
    {
        $this->visit('2026-11-12', ['country' => 'NO', 'city' => 'Bergen', 'visitor' => 'a'], ['/'], ['phone' => true]);
        $this->visit('2026-11-12', ['country' => 'NO', 'city' => 'Bergen', 'visitor' => 'a']);
        app(Rollup::class)->catchUp($this->site);
        $rows = fn () => DB::table('daily_stats')->where('dimension', 'place')->get();
        $saved = $rows();
        DB::table('daily_stats')->where('dimension', 'place')->delete();

        (require database_path('migrations/2027_01_02_170000_add_places_to_daily_stats.php'))->up();

        $this->assertCount(1, $saved);
        $this->assertEquals($saved, $rows());
    }
}
