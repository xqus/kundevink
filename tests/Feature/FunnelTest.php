<?php

namespace Tests\Feature;

use App\Models\Funnel;
use App\Models\Site;
use App\Models\User;
use App\Stats\Rollup;
use App\Tracking\HitProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FunnelTest extends TestCase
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
        $this->actingAs($this->owner);
    }

    /** A visit where each step comes $seconds after the one before it. "!phone" is an action. */
    private function visit(array $steps, string $source = 'Google', string $day = '2026-11-16', int $seconds = 60): int
    {
        $start = Carbon::parse("$day 08:00:00");
        $id = DB::table('visits')->insertGetId(['site_id' => $this->site->id, 'day' => $day, 'hour' => 9, 'visitor' => md5(uniqid('', true)), 'started_at' => $start, 'last_seen_at' => $start, 'source' => $source]);
        foreach ($steps as $i => $step) {
            $this->event($id, $step, $start->copy()->addSeconds($i * $seconds), $day);
        }

        return $id;
    }

    private function event(int $visit, string $step, Carbon $at, string $day = '2026-11-16'): void
    {
        $isAction = $step[0] === '!';
        DB::table('events')->insert(['site_id' => $this->site->id, 'visit_id' => $visit, 'day' => $day, 'hour' => 9, 'occurred_at' => $at,
            'kind' => $isAction ? 'action' : 'pageview', 'name' => $isAction ? substr($step, 1) : '', 'path' => $isAction ? '/' : $step]);
    }

    /** @param list<string> $steps a path, "event:phone" or "goal:1" */
    private static function form(array $steps, string $name = 'Salg'): array
    {
        return ['name' => $name, 'steps' => array_map(fn (string $step) => preg_match('/^(event|goal):/', $step) ? ['type' => 'action', 'action' => $step] : ['type' => 'page', 'page' => $step], $steps)];
    }

    private function funnel(array $steps, string $name = 'Salg'): Funnel
    {
        $this->post(route('funnels.store', $this->site), self::form($steps, $name))->assertSessionHasNoErrors();

        return $this->site->funnels()->where('name', $name)->sole();
    }

    /** @return list<int> visits at each step */
    private function counts(Funnel $funnel, array $query = []): array
    {
        return $this->get(route('funnels.show', [$this->site, $funnel] + $query))->assertOk()->viewData('result')->steps->pluck('visits')->all();
    }

    #[DataProvider('journeys')]
    public function test_steps_count_only_in_order(array $steps, array $journey, array $expected, int $seconds = 60): void
    {
        $this->visit($journey, seconds: $seconds);

        $this->assertSame($expected, $this->counts($this->funnel($steps)));
    }

    public static function journeys(): array
    {
        $sale = ['/', '/priser', 'event:phone'];

        return [
            'all the way' => [$sale, ['/', '/priser', '!phone'], [1, 1, 1]],
            'other things between' => [$sale, ['/om', '/', '/a', '/priser', '!form', '/b', '!phone'], [1, 1, 1]],
            'wrong order' => [$sale, ['/priser', '!phone', '/'], [1, 0, 0]],
            'a step is missing' => [$sale, ['/', '!phone'], [1, 0, 0]],
            'starts later, and goes back' => [$sale, ['!phone', '/priser', '/', '/priser', '!phone'], [1, 1, 1]],
            'counts once' => [$sale, ['/', '/priser', '/', '/priser', '!phone', '!phone'], [1, 1, 1]],
            'never starts' => [$sale, ['/priser', '!phone'], [0, 0, 0]],
            'the same page twice needs two views' => [['/a', '/a'], ['/a'], [1, 0]],
            'the same page twice' => [['/a', '/a'], ['/a', '/b', '/a'], [1, 1]],
            'everything in the same second' => [$sale, ['/', '/priser', '!phone'], [1, 1, 1], 0],
            'several pages' => [['/tjenester/*', '/bl%C3%A5b%C3%A6r'], ['/tjenester', '/Tjenester/bad', '/blåbær'], [1, 1]],
            'a full address' => [['https://www.eksempel.no/priser?a=1', 'event:form'], ['/priser', '!form'], [1, 1]],
        ];
    }

    public function test_time_decides_when_an_event_was_added_afterwards(): void
    {
        $visit = $this->visit(['/', '/priser']);
        $this->event($visit, '!phone', Carbon::parse('2026-11-16 08:00:30'));

        $this->assertSame([1, 1, 1], $this->counts($this->funnel(['/', 'event:phone', '/priser'])));
    }

    public function test_steps_cannot_be_spread_over_two_visits(): void
    {
        $this->visit(['/']);
        $this->visit(['/priser']);

        $this->assertSame([1, 0], $this->counts($this->funnel(['/', '/priser'])));
    }

    public function test_an_action_that_happens_again_after_the_earlier_steps_counts(): void
    {
        $hit = fn (array $data) => $this->call('POST', '/h', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 'REMOTE_ADDR' => '84.208.20.110'],
            content: json_encode($data + ['site' => $this->site->public_id, 'type' => 'view', 'url' => 'https://eksempel.no/']))->assertNoContent();
        $hit([]);
        $hit(['type' => 'event', 'name' => 'phone', 'lead' => true]);
        $hit(['url' => 'https://eksempel.no/priser']);
        $hit(['type' => 'event', 'name' => 'phone', 'lead' => true, 'url' => 'https://eksempel.no/priser']);
        app(HitProcessor::class)->drain();

        $this->assertSame([1, 1], $this->counts($this->funnel(['/priser', 'event:phone'])));
        $this->assertDatabaseHas('visits', ['leads' => 1]);
    }

    public function test_numbers_are_the_same_before_and_after_the_nightly_job_and_stay_when_visits_are_deleted(): void
    {
        $funnel = $this->funnel(['/', '/priser', 'event:phone']);
        $this->visit(['/', '/priser', '!phone']);
        $this->visit(['/', '/priser'], day: '2026-11-12');
        $this->visit(['/'], day: '2026-11-18');
        $before = $this->counts($funnel);
        $this->assertSame([3, 2, 1], $before);

        app(Rollup::class)->catchUp($this->site->fresh());
        $this->assertSame($before, $this->counts($funnel));
        $this->assertDatabaseMissing('funnel_daily_stats', ['day' => '2026-11-18']);

        DB::table('events')->where('day', '<', '2026-11-18')->delete();
        $this->assertSame($before, $this->counts($funnel));
    }

    public function test_a_new_funnel_and_new_steps_count_finished_days(): void
    {
        $this->visit(['/', '/priser']);
        $this->visit(['/', '/kontakt']);
        $this->visit(['/', '/kontakt']);
        app(Rollup::class)->catchUp($this->site);

        $funnel = $this->funnel(['/', '/priser']);
        $this->assertSame([2 + 1, 1], $this->counts($funnel));
        $this->assertDatabaseHas('funnel_daily_stats', ['funnel_id' => $funnel->id, 'day' => '2026-11-16', 'position' => 2, 'visits' => 1]);

        $this->patch(route('funnels.update', [$this->site, $funnel]), self::form(['/', '/kontakt']))->assertSessionHasNoErrors();
        $this->assertSame([3, 2], $this->counts($funnel));
    }

    public function test_totals_from_older_days_follow_a_new_name_but_not_new_steps(): void
    {
        $this->site->update(['first_hit_at' => '2026-01-01 08:00:00', 'rolled_through' => '2026-11-17']);
        DB::table('daily_stats')->insert(['site_id' => $this->site->id, 'dimension' => 'total', 'day' => '2026-01-01', 'visits' => 1]);
        $funnel = $this->funnel(['/', '/priser']);
        $this->assertSame('2026-08-21', $funnel->counted_from);
        DB::table('funnel_daily_stats')->insert(['funnel_id' => $funnel->id, 'day' => '2026-08-21', 'position' => 1, 'visits' => 7]);

        $this->patch(route('funnels.update', [$this->site, $funnel]), self::form(['/', '/priser'], 'Nytt navn'))->assertSessionHasNoErrors();
        $this->assertSame([7, 0], $this->counts($funnel, ['period' => '12m']));
        $this->get(route('funnels.show', [$this->site, $funnel, 'period' => '12m']))->assertSee('Trakten har tall fra 21. august 2026');

        $this->patch(route('funnels.update', [$this->site, $funnel]), self::form(['/', '/kontakt']))->assertSessionHasNoErrors();
        $this->assertSame([0, 0], $this->counts($funnel, ['period' => '12m']));
    }

    public function test_filters_and_comparison(): void
    {
        $this->visit(['/', '/priser']);
        $this->visit(['/'], 'Facebook');
        $this->visit(['/', '/priser'], day: '2026-11-11');
        $this->visit(['/'], day: '2026-11-11');
        $this->visit(['/'], day: '2026-11-11');
        $this->visit(['/'], day: '2026-11-11');
        $funnel = $this->funnel(['/', '/priser']);
        app(Rollup::class)->catchUp($this->site->fresh());

        $this->assertSame([1, 0], $this->counts($funnel, ['period' => '7d', 'filter' => ['referrer' => 'Facebook']]));
        $result = $this->get(route('funnels.show', [$this->site, $funnel, 'from' => '2026-11-15', 'to' => '2026-11-18']))->viewData('result');
        $this->assertSame([0.5, 0.25, true], [$result->rate, $result->before, $result->change['up']]);
        $this->assertSame([1, 1], [$result->worst->lost, $result->worst->visits]);
        $this->assertSame([[2, 4], [1, 1]], $result->steps->map(fn (object $row) => [$row->visits, $row->before->visits])->all());
        $this->assertSame([3, 0.25], [$result->steps[1]->before->lost, $result->steps[1]->before->kept]);
        $this->get(route('funnels.show', [$this->site, $funnel, 'from' => '2026-11-15', 'to' => '2026-11-18']))
            ->assertSeeInOrder(['Startet', 'tok det første steget. Før: 4', "1 av 2 besøk tok alle stegene. Før: 25,0\u{00A0}%", 'Størst frafall', "1 av 2 besøk kom ikke dit (50,0\u{00A0}%)", 'startet trakten', "50,0\u{00A0}% av de som startet"]);
        $this->get(route('funnels.show', [$this->site, $funnel, 'compare' => 'none']))->assertOk()->assertDontSee('class="before"', false);
    }

    public function test_a_goal_as_a_step_follows_the_goal_and_cannot_be_deleted(): void
    {
        $this->visit(['/', '/takk']);
        $this->visit(['/', '/kvittering']);
        $this->visit(['/', '/kvittering']);
        app(Rollup::class)->catchUp($this->site);
        $goal = $this->site->goals()->create(['name' => 'Bestilte', 'pattern' => '/takk', 'is_lead' => true]);
        $funnel = $this->funnel(['/', "goal:{$goal->id}"]);
        $this->assertSame([3, 1], $this->counts($funnel));

        $this->patch(route('goals.update', [$this->site, $goal]), ['pattern' => '/kvittering', 'name' => 'Kjøpte', 'is_lead' => '1'])->assertSessionHasNoErrors();
        $this->assertSame([3, 2], $this->counts($funnel));

        $this->followingRedirects()->delete(route('goals.destroy', [$this->site, $goal]))->assertSee('Målet er et steg i')->assertSee('Salg');
        $this->assertModelExists($goal);

        $this->delete(route('funnels.destroy', [$this->site, $funnel]));
        $this->delete(route('goals.destroy', [$this->site, $goal]));
        $this->assertModelMissing($goal);
    }

    #[DataProvider('mistakes')]
    public function test_mistakes_are_explained(array $data, string $field): void
    {
        $this->funnel(['/', '/priser'], 'Opptatt');

        $this->post(route('funnels.store', $this->site), $data)->assertSessionHasErrors($field);
        $this->assertSame(1, Funnel::count());
        $this->get(route('funnels.create', $this->site))->assertOk();
    }

    public static function mistakes(): array
    {
        return [
            'nothing' => [[], 'steps'],
            'one step' => [self::form(['/', '']), 'steps'],
            'too many steps' => [self::form(array_fill(0, 9, '/')), 'steps'],
            'no name' => [self::form(['/', '/a'], ' '), 'name'],
            'same name' => [self::form(['/', '/a'], 'Opptatt'), 'name'],
            'unknown action' => [self::form(['/', 'event:Finnes ikke']), 'steps.1.action'],
            'unknown goal' => [self::form(['/', '', 'goal:999']), 'steps.2.action'],
            'steps as text' => [['name' => 'A', 'steps' => 'tull'], 'steps'],
            'a step as text' => [['name' => 'A', 'steps' => ['tull']], 'steps.0'],
        ];
    }

    public function test_only_those_who_manage_the_site_can_change_funnels(): void
    {
        $funnel = $this->funnel(['/', '/priser']);
        $client = User::factory()->client()->create()->fresh();
        $this->site->clients()->attach($client);

        $this->actingAs($client)->get(route('funnels.show', [$this->site, $funnel]))->assertOk()->assertDontSee('Endre trakten');
        $this->get(route('funnels', $this->site))->assertOk()->assertSee('Salg')->assertDontSee('Ny trakt');
        $this->get(route('funnels.create', $this->site))->assertForbidden();
        $this->delete(route('funnels.destroy', [$this->site, $funnel]))->assertForbidden();
        $this->assertModelExists($funnel);
    }

    public function test_another_site_reaches_neither_the_funnel_nor_its_goals(): void
    {
        $goal = $this->site->goals()->create(['name' => 'Bestilte', 'pattern' => '/takk', 'is_lead' => true]);
        $funnel = $this->funnel(['/', "goal:{$goal->id}"]);
        $other = Site::factory()->create();
        $this->actingAs(User::factory()->create(['account_id' => $other->account_id])->fresh());

        $this->get(route('funnels.show', [$other, $funnel]))->assertNotFound();
        $this->get(route('funnels.edit', [$other, $funnel]))->assertNotFound();
        $this->patch(route('funnels.update', [$other, $funnel]), self::form(['/', '/a']))->assertNotFound();
        $this->delete(route('funnels.destroy', [$other, $funnel]))->assertNotFound();
        $this->post(route('funnels.store', $other), self::form(['/', "goal:{$goal->id}"]))->assertSessionHasErrors('steps.1.action');
    }

    public function test_a_deleted_site_takes_its_funnels_along(): void
    {
        $goal = $this->site->goals()->create(['name' => 'Bestilte', 'pattern' => '/takk', 'is_lead' => true]);
        $this->visit(['/', '/takk']);
        app(Rollup::class)->catchUp($this->site);
        $this->funnel(['/', "goal:{$goal->id}"]);

        $this->site->fresh()->delete();

        $this->assertDatabaseCount('funnels', 0);
        $this->assertDatabaseCount('funnel_steps', 0);
        $this->assertDatabaseCount('funnel_daily_stats', 0);
    }
}
