<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use App\Support\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewChoicesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-18 10:00:00');
        $this->user = User::factory()->create();
        $this->site = Site::factory()->create(['account_id' => $this->user->account_id, 'first_hit_at' => '2026-11-10 08:00:00']);
    }

    private function choose(array $choices): void
    {
        $this->actingAs($this->user)->patchJson(route('account.view'), $choices)->assertNoContent();
        $this->actingAs($this->user->refresh());
    }

    private function period(string $route = 'dashboard', array $query = [], ?Site $site = null): Period
    {
        return $this->get(route($route, ['site' => $site ?? $this->site] + $query))->assertOk()->viewData('period');
    }

    public function test_choices_are_there_on_every_page_and_site(): void
    {
        $this->choose(['period' => '3m', 'step' => 'week']);
        $this->choose(['compare' => 'last-year', 'metric' => 'time']);
        $other = Site::factory()->create(['account_id' => $this->user->account_id]);

        foreach (['dashboard', 'leads', 'goals', 'funnels', 'visits'] as $route) {
            $period = $this->period($route, site: $other);
            $this->assertSame(['3m', 'last-year', 'week'], [$period->preset, $period->comparison, $period->bucket()], $route);
        }

        $html = $this->get(route('dashboard', $this->site))->assertViewHas('metric', 'time')->getContent();
        $this->assertSame(1, preg_match('/data-address="[^"?]+\?([^"]+)"/', $html, $address));
        parse_str(html_entity_decode($address[1]), $query);
        $this->assertEquals(['compare' => 'last-year', 'metric' => 'time', 'period' => '3m', 'step' => 'week'], $query);
    }

    public function test_the_address_wins_and_is_not_kept(): void
    {
        $this->choose(['period' => '3m', 'step' => 'week']);

        $linked = $this->period(query: ['period' => '12m']);
        $this->assertSame(['12m', 'week'], [$linked->preset, $linked->bucket()]);
        $this->assertSame('day', $this->period(query: ['period' => '30d'])->bucket());
        $this->assertSame('2026-11-02', $this->period(query: ['from' => '2026-11-02', 'to' => '2026-11-08'])->from->toDateString());
        $this->assertSame('3m', $this->period()->preset);
    }

    public function test_today_means_today_and_own_dates_last_for_the_day(): void
    {
        $this->choose(['period' => 'today']);
        $this->choose(['from' => '2026-11-02', 'to' => '2026-11-08']);
        $this->assertSame(['2026-11-02', '2026-11-08'], [$this->period()->from->toDateString(), $this->period()->to->toDateString()]);

        // Past midnight where the site belongs, though not yet in UTC.
        $this->travelTo('2026-11-18 23:30:00');
        $period = $this->period();
        $this->assertSame(['today', '2026-11-19'], [$period->preset, $period->from->toDateString()]);
    }

    public function test_the_tabs_and_the_kind_of_chart_are_kept(): void
    {
        $this->choose(['tabs' => ['exit']]);
        $this->choose(['tabs' => ['browser'], 'style' => 'bars']);

        $this->get(route('dashboard', $this->site))->assertSee('data-chart-style="bars"', false)
            ->assertSeeInOrder(['aria-controls="pane-page" aria-selected="false"', 'aria-controls="pane-exit" aria-selected="true"', 'aria-controls="pane-referrer" aria-selected="true"', 'aria-controls="pane-browser" aria-selected="true"'], false);
    }

    public function test_the_last_30_days_left_the_menu_but_still_work_where_they_were_chosen(): void
    {
        $this->user->forceFill(['view_choices' => ['period' => ['period' => '30d', 'step' => null]]])->save();
        $this->user->refresh();
        $this->actingAs($this->user)->get(route('dashboard', $this->site))->assertOk()->assertSee('Siste 30 dager')->assertDontSee('data-key="R"', false);
        $this->get(route('dashboard', [$this->site, 'period' => '4w']))->assertSee('Siste 4 uker')->assertDontSee('Siste 30 dager');
    }

    public function test_a_saved_view_and_a_shared_link_are_not_changed_by_what_someone_chose(): void
    {
        $this->choose(['period' => 'today', 'compare' => 'none', 'metric' => 'time']);
        $this->site->savedViews()->create(['name' => 'Fra Google', 'query' => ['filter' => ['referrer' => 'Google']]]);
        $this->site->forceFill(['share_token' => 'secret-token'])->save();

        $this->get(route('dashboard', $this->site))->assertSee('?filter%5Breferrer%5D=Google&amp;period=4w&amp;compare=previous&amp;metric=leads', false);
        $shared = $this->get(route('shared', 'secret-token'))->assertOk()->assertDontSee('data-remember-url', false);
        $this->assertSame(['4w', 'previous', 'leads'], [$shared->viewData('period')->preset, $shared->viewData('period')->comparison, $shared->viewData('metric')]);
    }

    public function test_only_known_choices_are_accepted(): void
    {
        $this->actingAs($this->user)->patchJson(route('account.view'), ['period' => 'x', 'from' => '2026-11-02', 'compare' => 'x', 'metric' => 'x', 'style' => 'x', 'step' => 'x', 'tabs' => ['x']])
            ->assertJsonValidationErrors(['period', 'to', 'compare', 'metric', 'style', 'step', 'tabs.0']);
        $this->assertNull($this->user->fresh()->view_choices);
    }
}
