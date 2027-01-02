<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Site;
use App\Models\User;
use App\Stats\Rollup;
use App\Stats\SiteStats;
use App\Support\PathPattern;
use App\Tracking\HitProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoalTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-18 10:00:00');
        $this->site = Site::factory()->create(['domain' => 'eksempel.no', 'first_hit_at' => '2026-11-10 08:00:00']);
        $this->owner = User::factory()->create(['account_id' => $this->site->account_id])->fresh();
    }

    /** A visit that opens some pages a minute apart. "!phone" is a click on the page before it. */
    private function visit(array $steps, string $source = 'Google', string $day = '2026-11-16'): int
    {
        $start = Carbon::parse("$day 08:00:00");
        $pages = array_values(array_filter($steps, fn (string $step) => $step[0] !== '!'));
        $id = DB::table('visits')->insertGetId([
            'site_id' => $this->site->id, 'day' => $day, 'hour' => 9, 'visitor' => md5(uniqid('', true)), 'started_at' => $start, 'last_seen_at' => $start->copy()->addMinutes(count($steps)),
            'pageviews' => count($pages), 'leads' => count($steps) - count($pages), 'source' => $source, 'entry_path' => $pages[0], 'device' => 'mobile',
        ]);
        $path = '/';
        foreach ($steps as $i => $step) {
            $isAction = $step[0] === '!';
            $path = $isAction ? $path : $step;
            DB::table('events')->insert(['site_id' => $this->site->id, 'visit_id' => $id, 'day' => $day, 'hour' => 9, 'occurred_at' => $start->copy()->addMinutes($i),
                'kind' => $isAction ? 'action' : 'pageview', 'name' => $isAction ? substr($step, 1) : '', 'is_lead' => $isAction, 'path' => $path]);
        }

        return $id;
    }

    private function event(string $name, bool $isLead): void
    {
        $this->hit('https://eksempel.no/', ['type' => 'event', 'name' => $name, 'lead' => $isLead]);
    }

    private function hit(string $url, array $data = []): void
    {
        $this->call('POST', '/h', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 'REMOTE_ADDR' => '84.208.20.110'],
            content: json_encode($data + ['site' => $this->site->public_id, 'type' => 'view', 'url' => $url]))->assertNoContent();
        app(HitProcessor::class)->drain();
    }

    private function createGoal(string $pattern = '/takk', string $name = 'Bestilte', bool $isLead = true): Goal
    {
        $this->actingAs($this->owner)->post(route('goals.store', $this->site), ['type' => 'page', 'pattern' => $pattern, 'name' => $name, 'is_lead' => (int) $isLead])->assertSessionHasNoErrors();

        return $this->site->goals()->where('name', $name)->sole();
    }

    private function leads(string $name = 'Bestilte'): int
    {
        $stats = new SiteStats($this->site->fresh());

        return (int) $stats->top('lead', Carbon::parse('2026-11-10', 'Europe/Oslo'), $this->site->today())->firstWhere('value', $name)?->actions;
    }

    #[DataProvider('patterns')]
    public function test_patterns(string $pattern, string $path, bool $matches): void
    {
        $this->assertSame($matches, PathPattern::matches(PathPattern::normalise($pattern, 'eksempel.no'), $path));
    }

    public static function patterns(): array
    {
        return [
            'the page' => ['/takk', '/takk', true],
            'not a page below it' => ['/takk', '/takk/2', false],
            'slash at the end' => ['/takk/', '/takk', true],
            'pasted address' => ['https://www.eksempel.no/takk?ordre=1#topp', '/takk', true],
            'address without https' => ['eksempel.no/takk', '/takk', true],
            'encoded letters' => ['/bl%C3%A5b%C3%A6r', '/blåbær', true],
            'upper case' => ['/Takk', '/takk', true],
            'below' => ['/ordre/*', '/ordre/12', true],
            'not the page itself' => ['/ordre/*', '/ordre', false],
            'anywhere' => ['*kvittering*', '/no/kvittering-2', true],
            'a dot is a dot' => ['/a.html', '/aXhtml', false],
            'front page' => ['https://eksempel.no', '/', true],
        ];
    }

    public function test_a_new_goal_counts_earlier_visits_once_each(): void
    {
        $first = $this->visit(['/', '/takk', '/', '/takk', '!phone']);
        $this->visit(['/']);
        app(Rollup::class)->catchUp($this->site);

        $this->createGoal();

        $this->assertSame(1, $this->leads());
        $this->assertSame(2, DB::table('visits')->where('id', $first)->value('leads'));
        $this->assertDatabaseHas('daily_stats', ['site_id' => $this->site->id, 'dimension' => 'total', 'day' => '2026-11-16', 'leads' => 2]);
    }

    public function test_new_page_views_reach_the_goal_once_per_visit(): void
    {
        $this->createGoal('/ordre/*');
        $this->hit('https://eksempel.no/ordre');
        $this->assertSame(0, $this->leads());

        $this->hit('https://eksempel.no/ordre/1');
        $this->hit('https://eksempel.no/ordre/2');

        $this->assertSame(1, $this->leads());
        $this->assertDatabaseHas('visits', ['site_id' => $this->site->id, 'leads' => 1, 'pageviews' => 3]);
    }

    public function test_changing_and_deleting_a_goal_counts_again(): void
    {
        $visit = $this->visit(['/', '/takk']);
        $this->visit(['/kvittering']);
        $this->visit(['/kvittering']);
        app(Rollup::class)->catchUp($this->site);
        $goal = $this->createGoal();

        $this->patch(route('goals.update', [$this->site, $goal]), ['pattern' => '/kvittering', 'name' => 'Kjøpte', 'is_lead' => '1'])->assertSessionHasNoErrors();
        $this->assertSame([0, 2], [$this->leads(), $this->leads('Kjøpte')]);
        $this->assertSame(0, DB::table('visits')->where('id', $visit)->value('leads'));

        $this->delete(route('goals.destroy', [$this->site, $goal]))->assertRedirect(route('goals', $this->site));
        $this->assertSame(0, $this->leads('Kjøpte'));
        $this->assertSame(0, (int) DB::table('visits')->sum('leads'));
        $this->assertDatabaseMissing('events', ['kind' => 'action']);
    }

    public function test_a_new_name_follows_totals_from_days_without_visits(): void
    {
        $goal = $this->createGoal();
        DB::table('daily_stats')->insert(['site_id' => $this->site->id, 'dimension' => 'lead', 'day' => '2026-01-05', 'value' => 'Bestilte', 'actions' => 4]);

        $this->patch(route('goals.update', [$this->site, $goal]), ['pattern' => '/takk', 'name' => 'Kjøpte', 'is_lead' => '1'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('daily_stats', ['day' => '2026-01-05', 'value' => 'Kjøpte', 'actions' => 4]);
    }

    public function test_an_event_can_be_a_goal_before_it_has_happened(): void
    {
        $this->actingAs($this->owner)->post(route('goals.store', $this->site), ['type' => 'event', 'event' => 'Åpnet chatten'])
            ->assertRedirect(route('goals', ['site' => $this->site, 'goal' => 'Åpnet chatten']));

        $this->assertDatabaseEmpty('action_rules');
        $this->get(route('goals', $this->site))->assertSee('Åpnet chatten');
        $this->get(route('goals', ['site' => $this->site, 'goal' => 'Åpnet chatten']))->assertOk()->assertSee('Ingen har nådd målet i perioden');
    }

    public function test_the_code_on_the_site_decides_whether_an_event_goal_is_a_lead(): void
    {
        $this->actingAs($this->owner)->post(route('goals.store', $this->site), ['type' => 'event', 'event' => 'Logget inn']);
        $row = fn () => $this->get(route('goals', $this->site))->assertOk()->viewData('goals')->firstWhere('name', 'Logget inn');
        $this->assertNull($row()->isLead);

        $this->event('Logget inn', false);
        $this->event('Logget inn', false);
        $this->assertSame([2, false, 0], [$row()->count, $row()->isLead, $this->leads('Logget inn')]);
        $page = $this->get(route('goals', ['site' => $this->site, 'goal' => 'Logget inn']))->assertOk()->assertSee('er ikke et kundevink');
        $this->assertSame([2, 1], [collect($page->viewData('points'))->sum('value'), $page->viewData('journeys')->count()]);

        // The site now marks it as a lead. Both kinds are the same goal.
        $this->event('Logget inn', true);
        $this->assertSame([3, true, 1], [$row()->count, $row()->isLead, $this->leads('Logget inn')]);
        $this->event('Logget inn', true);
        $this->assertTrue($row()->isLead);

        $this->delete(route('goals.destroy', [$this->site, Goal::sole()]))->assertRedirect(route('goals', $this->site));
        $this->assertSame(1, $this->leads('Logget inn'));
    }

    public function test_a_page_goal_does_not_have_to_be_a_lead(): void
    {
        $visit = $this->visit(['/', '/priser']);
        app(Rollup::class)->catchUp($this->site);
        $goal = $this->createGoal('/priser', 'Så prisene', false);
        $this->hit('https://eksempel.no/priser');
        $this->hit('https://eksempel.no/priser');

        $row = fn () => $this->get(route('goals', $this->site))->viewData('goals')->firstWhere('name', 'Så prisene');
        $this->assertSame([2, false, 0], [$row()->count, $row()->isLead, (int) DB::table('visits')->sum('leads')]);
        $this->get(route('goals', ['site' => $this->site, 'goal' => 'Så prisene']))->assertOk()->assertSee(route('visits.show', [$this->site, '2026-11-16', $visit]));
        $this->get(route('leads', $this->site))->assertDontSee('Så prisene');

        $this->patch(route('goals.update', [$this->site, $goal]), ['pattern' => '/priser', 'name' => 'Så prisene', 'is_lead' => '1'])->assertSessionHasNoErrors();
        $this->assertSame([2, true, 2, 2], [$row()->count, $row()->isLead, $this->leads('Så prisene'), (int) DB::table('visits')->sum('leads')]);
    }

    public function test_only_what_is_counted_without_code_can_be_chosen_in_settings(): void
    {
        $this->visit(['/', '!phone', '!Booket time']);
        $this->actingAs($this->owner)->patch(route('settings.action', $this->site), ['name' => 'Booket time', 'is_lead' => '0'])->assertSessionHasErrors('name');
        $this->patch(route('settings.action', $this->site), ['name' => 'phone', 'is_lead' => '0'])->assertSessionHasNoErrors();

        $this->assertSame([0, 1], [$this->leads('phone'), $this->leads('Booket time')]);
        $this->get(route('settings.leads', $this->site))->assertOk()->assertSee('Booket time');
        $this->get(route('goals', $this->site))->assertSee('Booket time')->assertDontSee('Trykket på telefonnummer');
    }

    public function test_the_goal_shows_the_way_there(): void
    {
        $this->visit(['/', '/priser', '/priser', '/takk', '/']);
        $this->visit(['/', '/priser', '/takk']);
        $this->visit(['/takk'], 'Facebook');
        $this->visit(['/'], 'Facebook');
        $this->createGoal();

        $page = $this->get(route('goals', ['site' => $this->site, 'goal' => 'Bestilte']))->assertOk();

        $this->assertSame([[['/', '/priser'], 2], [[], 1]], $page->viewData('routes')->map(fn ($route) => [$route->steps, $route->count])->all());
        $this->assertSame(['/priser' => 2, '' => 1], $page->viewData('lastPages')->all());
        $this->assertSame([['Google', 2, 1], ['Facebook', 1, 0.5]], $page->viewData('origins')['referrer']->map(fn ($row) => [$row->value, $row->reached, $row->share])->all());
        $this->assertSame([3, 0.75], [$page->viewData('row')->count, $page->viewData('row')->share]);
        $this->assertEquals(120, $page->viewData('journeys')->median('seconds'));
    }

    public function test_the_way_to_an_action_ends_on_the_page_it_happened_on(): void
    {
        $this->visit(['/', '/kontakt', '!phone', '/om-oss']);

        $page = $this->actingAs($this->owner)->get(route('goals', ['site' => $this->site, 'goal' => 'phone']))->assertOk();

        $this->assertSame(['/', '/kontakt'], $page->viewData('routes')->first()->steps);
    }

    public function test_long_routes_are_cut_in_the_middle(): void
    {
        $this->visit(['/', '/a', '/b', '/c', '/d', '/e', '/takk']);
        $this->createGoal();

        $page = $this->get(route('goals', ['site' => $this->site, 'goal' => 'Bestilte']))->assertOk();

        $this->assertSame(['/', null, '/c', '/d', '/e'], $page->viewData('routes')->first()->steps);
    }

    #[DataProvider('mistakes')]
    public function test_mistakes_are_explained(array $data, string $field): void
    {
        $this->visit(['/', '!phone', '!Lastet ned']);
        $this->createGoal();

        $this->post(route('goals.store', $this->site), $data)->assertSessionHasErrors($field);
        $this->assertSame(1, Goal::count());
    }

    public static function mistakes(): array
    {
        return [
            'no type' => [[], 'type'],
            'no choice of lead' => [['type' => 'page', 'name' => 'A', 'pattern' => '/a'], 'is_lead'],
            'no address' => [['type' => 'page', 'name' => 'A'], 'pattern'],
            'every page' => [['type' => 'page', 'name' => 'A', 'pattern' => '/*'], 'pattern'],
            'no name' => [['type' => 'page', 'pattern' => '/a'], 'name'],
            'same name' => [['type' => 'page', 'pattern' => '/a', 'name' => 'Bestilte'], 'name'],
            'name of an event' => [['type' => 'page', 'pattern' => '/a', 'name' => 'Lastet ned'], 'name'],
            'name of a built-in event' => [['type' => 'page', 'pattern' => '/a', 'name' => 'Sendte skjema'], 'name'],
            'event with the name of a goal' => [['type' => 'event', 'event' => 'Bestilte'], 'event'],
        ];
    }

    public function test_only_those_who_manage_the_site_can_change_goals(): void
    {
        $goal = $this->createGoal();
        $client = User::factory()->client()->create()->fresh();
        $this->site->clients()->attach($client);

        $this->actingAs($client)->get(route('goals', ['site' => $this->site, 'goal' => 'Bestilte']))->assertOk()->assertDontSee('Endre målet');
        $this->get(route('goals.create', $this->site))->assertForbidden();
        $this->delete(route('goals.destroy', [$this->site, $goal]))->assertForbidden();
        $this->assertModelExists($goal);
    }

    public function test_a_goal_from_another_site_is_not_found(): void
    {
        $goal = $this->createGoal();
        $other = Site::factory()->create();
        $stranger = User::factory()->create(['account_id' => $other->account_id])->fresh();

        $this->actingAs($stranger)->delete(route('goals.destroy', [$other, $goal]))->assertNotFound();
        $this->patch(route('goals.update', [$other, $goal]), ['pattern' => '/a', 'name' => 'A'])->assertNotFound();
        $this->get(route('goals', ['site' => $other, 'goal' => 'Bestilte']))->assertNotFound();
        $this->assertModelExists($goal);
    }
}
