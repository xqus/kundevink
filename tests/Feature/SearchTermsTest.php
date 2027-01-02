<?php

namespace Tests\Feature;

use App\Models\SearchConnection;
use App\Models\Site;
use App\Models\User;
use App\Search\Summary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SearchTermsTest extends TestCase
{
    use RefreshDatabase;

    private const SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';

    private User $owner;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google' => ['client_id' => 'id', 'client_secret' => 'hemmelig']]);
        $this->travelTo('2027-01-10 20:00:00');
        $this->owner = User::factory()->create()->fresh();
        $this->site = Site::factory()->create(['account_id' => $this->owner->account_id, 'first_hit_at' => now()])->fresh();
    }

    public function test_the_owner_connects_and_sees_search_terms_at_once(): void
    {
        $this->google(['sc-domain:eksempel-rorlegger.example', 'https://noe-annet.example/']);
        $state = $this->startConnecting();

        $this->get('/google/callback?code=kode&state='.$state)->assertRedirect(route('settings.google', $this->site));
        $this->assertDatabaseCount('search_terms', 0);
        $this->get(route('settings.google', $this->site))->assertOk()->assertSee('Google er koblet til')->assertSee('value="sc-domain:eksempel-rorlegger.example" selected', false);
        $this->get(route('settings.google', $this->site))->assertOk()->assertDontSee('<dialog', false);
        $this->put(route('search.update', $this->site), ['property' => 'sc-domain:eksempel-rorlegger.example'])->assertRedirect(route('settings.google', $this->site));

        $connection = $this->site->searchConnection()->first();
        $this->assertSame('sc-domain:eksempel-rorlegger.example', $connection->property);
        $this->assertSame('kari@example.com', $connection->google_email);
        $this->assertSame('varig-nokkel', $connection->refresh_token);
        $this->assertStringNotContainsString('varig-nokkel', DB::table('search_connections')->value('refresh_token'));
        $this->assertSame('2026-12-14', $connection->oldest_day->toDateString());

        // Two days with numbers. The position counts more on the day with more impressions.
        $this->get(route('dashboard', $this->site))->assertOk()->assertSee('rørlegger askøy')
            ->assertViewHas('search', function (array $search) {
                $row = $search['rows']->firstWhere('term', 'rørlegger askøy');

                return [(int) $row->clicks, (int) $row->impressions, round($row->position, 2)] === [5, 40, 3.5]
                    && (int) $search['total']->clicks === 11 && $search['named'] === 7
                    && $search['newest']->toDateString() === '2027-01-08';
            });
        $this->get(route('search-terms', ['site' => $this->site, 'row' => 'rørlegger askøy']))->assertOk()->assertSee('Visninger per dag')->assertSee('Plassering, 1 er øverst');
        $this->get(route('dashboard', ['site' => $this->site, 'period' => 'today']))->assertOk()->assertSee('Google er ikke klar med tallene for denne perioden ennå');
    }

    public function test_the_summary_says_in_words_how_the_site_did(): void
    {
        $details = fn (int $clicks, int $impressions, float $position) => str_replace("\u{00A0}", ' ', Summary::details((object) ['clicks' => $clicks, 'impressions' => $impressions, 'rate' => $clicks / $impressions, 'position' => $position]));

        $this->assertSame('Omtrent 1 av 445 visninger ble til et klikk (0,2 %). Plasseringen var 57,6 i snitt, altså rundt side 6 i søket. Så langt er det få som blar.', $details(2, 889, 57.6));
        $this->assertSame('Mer enn halvparten av visningene ble til et klikk (60,0 %). Plasseringen var 1,4 i snitt, altså blant de tre øverste treffene.', $details(12, 20, 1.4));
        $this->assertSame('Plasseringen var 9,0 i snitt, altså på første side i søket.', $details(0, 50, 9));
        $this->assertSame('Plasseringen var 10,5 i snitt, altså rundt side 2 i søket.', $details(1, 4, 10.5));

        $this->connection();
        $row = ['site_id' => $this->site->id, 'day' => '2027-01-08', 'term' => '', 'clicks' => 0, 'impressions' => 1, 'position' => 9];
        DB::table('search_terms')->insert($row);
        $this->actingAs($this->owner)->get(route('search-terms', $this->site))->assertOk()->assertSeeInOrder(['Google viste nettsiden', '1 gang', 'men ingen trykket seg inn.']);
        DB::table('search_terms')->update(['clicks' => 1, 'impressions' => 30]);
        $this->get(route('search-terms', $this->site))->assertSeeInOrder(['30 ganger, og det ga', '1 klikk']);
        $this->get(route('search-terms', ['site' => $this->site, 'from' => '2027-01-02', 'to' => '2027-01-04']))->assertSee('Nettsiden dukket ikke opp på Google i denne perioden.');
    }

    public function test_an_opened_term_shows_views_and_position_over_time(): void
    {
        $this->connection();
        $row = fn (string $day, int $clicks, int $impressions, float $position, string $term = 'rørlegger') => ['site_id' => $this->site->id, 'day' => $day, 'term' => $term, 'clicks' => $clicks, 'impressions' => $impressions, 'position' => $position];
        DB::table('search_terms')->insert([
            $row('2027-01-04', 1, 30, 2), $row('2027-01-05', 0, 10, 6), $row('2027-01-07', 0, 1, 4),
            $row('2027-01-08', 0, 5, 9, 'noe annet'),
        ]);
        $url = fn (array $query) => route('search-terms', ['site' => $this->site, 'row' => 'rørlegger'] + $query);

        $days = collect($this->actingAs($this->owner)->get($url(['period' => '7d']))->assertOk()
            ->assertSee('Mandag 4. januar: 30 visninger, 1 klikk, plassering 2,0', false)
            ->assertSee('Torsdag 7. januar: 1 visning, 0 klikk, plassering 4,0', false)
            ->assertSee('Fredag 8. januar: 0 visninger, 0 klikk"', false)
            ->assertSee('Lørdag 9. januar: ikke klart hos Google ennå', false)
            ->viewData('points'))->keyBy('short');
        $this->assertNull($days['6. jan']['position']);
        $this->assertTrue($days['8. jan']['known']);
        $this->assertFalse($days['9. jan']['known']);

        // Over a longer step the position counts more on the day with more impressions.
        $weeks = $this->get($url(['from' => '2026-12-21', 'to' => '2027-01-10', 'step' => 'week']))->viewData('points');
        $this->assertEqualsWithDelta((30 * 2 + 10 * 6 + 4) / 41, $weeks[2]['position'], 0.001);

        $this->get($url(['from' => '2027-01-04', 'to' => '2027-01-04']))->assertOk()->assertSee('Velg en lengre periode');
    }

    public function test_a_callback_nobody_started_is_refused(): void
    {
        $this->actingAs($this->owner)->get('/google/callback?code=kode&state=gjettet')->assertForbidden();
        $this->startConnecting();
        $this->get('/google/callback?code=kode&state=gjettet')->assertForbidden();
        $this->assertDatabaseCount('search_connections', 0);
    }

    public function test_nothing_is_stored_without_permission_to_read_search_console(): void
    {
        $this->get('/google/callback?error=access_denied&state='.$this->startConnecting())->assertSessionHas('warning', 'Google ble ikke koblet til.');

        $this->google([], 'openid email');
        $this->get('/google/callback?code=kode&state='.$this->startConnecting())->assertRedirect();
        $this->assertDatabaseCount('search_connections', 0);
    }

    public function test_nothing_is_suggested_when_no_property_is_certainly_the_site(): void
    {
        $this->google(['https://eksempel-rorlegger.example/', 'https://www.eksempel-rorlegger.example/']);
        $this->get('/google/callback?code=kode&state='.$this->startConnecting())->assertRedirect(route('settings.google', $this->site));
        $this->get(route('dashboard', $this->site))->assertOk()->assertViewHas('search', null);
        $this->followingRedirects()->get(route('search.choose', $this->site))->assertOk()->assertSee('Velg et nettsted')->assertSee('https://www.eksempel-rorlegger.example/');

        $this->put(route('search.update', $this->site), ['property' => 'https://en-annens.example/'])->assertStatus(422);
        $this->put(route('search.update', $this->site), ['property' => 'https://www.eksempel-rorlegger.example/'])->assertRedirect();
        $this->assertSame('https://www.eksempel-rorlegger.example/', $this->site->searchConnection()->value('property'));
        $this->assertDatabaseHas('search_terms', ['site_id' => $this->site->id, 'term' => 'rørlegger askøy']);
    }

    public function test_the_schedule_fetches_new_days_and_the_history_without_doubling(): void
    {
        $this->google([]);
        $connection = $this->connection();

        foreach (range(1, 6) as $run) {
            $this->artisan('search:fetch')->assertSuccessful();
        }
        $this->assertSame('2025-09-10', $connection->fresh()->oldest_day->toDateString());
        $this->assertSame(5, (int) DB::table('search_terms')->where('term', 'rørlegger askøy')->sum('clicks'));

        // Nothing is due until six hours have passed.
        $sent = count(Http::recorded());
        $this->artisan('search:fetch')->assertSuccessful();
        Http::assertSentCount($sent);
        $this->travel(7)->hours();
        $this->artisan('search:fetch')->assertSuccessful();
        $this->assertSame(5, (int) DB::table('search_terms')->where('term', 'rørlegger askøy')->sum('clicks'));
    }

    public function test_lost_access_keeps_the_numbers_and_asks_the_owner_to_connect_again(): void
    {
        $connection = $this->connection();
        DB::table('search_terms')->insert(['site_id' => $this->site->id, 'day' => '2027-01-08', 'term' => '', 'clicks' => 3, 'impressions' => 9, 'position' => 2]);
        Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);

        $this->artisan('search:fetch')->assertSuccessful();

        $this->assertNotNull($connection->fresh()->lost_access_at);
        $this->actingAs($this->owner)->get(route('dashboard', $this->site))->assertSee('Koble til på nytt')->assertSee('3 klikk');
    }

    public function test_connecting_again_keeps_the_chosen_property(): void
    {
        $connection = $this->connection();
        $connection->update(['property' => 'https://noe-annet.example/', 'lost_access_at' => now()]);
        $this->google(['sc-domain:eksempel-rorlegger.example', 'https://noe-annet.example/']);

        $this->get('/google/callback?code=kode&state='.$this->startConnecting())
            ->assertSessionHas('google_choice', fn (array $choice) => $choice['selected'] === 'https://noe-annet.example/');

        $this->assertNull($connection->fresh()->lost_access_at);
        $this->assertSame('https://noe-annet.example/', $connection->fresh()->property);
    }

    public function test_an_account_without_properties_is_told_what_to_do(): void
    {
        $this->google([]);
        $this->get('/google/callback?code=kode&state='.$this->startConnecting());
        $this->get(route('settings.google', $this->site))->assertOk()->assertSee('har ingen nettsteder i Search Console');
    }

    public function test_a_passing_error_at_google_does_not_end_the_connection(): void
    {
        $connection = $this->connection();
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'kort']),
            'www.googleapis.com/*' => Http::response(['error' => ['message' => 'Quota', 'errors' => [['reason' => 'quotaExceeded']]]], 403),
        ]);

        $this->artisan('search:fetch')->assertFailed();

        $this->assertNull($connection->fresh()->lost_access_at);
        $this->assertNull($connection->fresh()->fetched_at);
    }

    public function test_disconnecting_deletes_the_terms_and_the_last_one_gives_the_key_back(): void
    {
        $other = Site::factory()->create(['account_id' => $this->owner->account_id, 'domain' => 'to.example']);
        $this->connection();
        $this->connection($other);
        DB::table('search_terms')->insert(['site_id' => $this->site->id, 'day' => '2027-01-08', 'term' => 'x', 'clicks' => 3, 'impressions' => 9, 'position' => 2]);
        Http::fake();

        $this->actingAs($this->owner)->delete(route('search.disconnect', $this->site))->assertRedirect();
        $this->assertDatabaseCount('search_terms', 0);
        Http::assertNothingSent(); // The other site still uses the same Google account.

        $other->delete();
        Http::assertSent(fn (Request $request) => $request->url() === 'https://oauth2.googleapis.com/revoke' && $request['token'] === 'varig-nokkel');
    }

    public function test_only_those_who_manage_the_site_can_connect_and_the_public_page_never_shows_terms(): void
    {
        $this->connection();
        DB::table('search_terms')->insert([
            ['site_id' => $this->site->id, 'day' => '2027-01-08', 'term' => '', 'clicks' => 3, 'impressions' => 9, 'position' => 2],
            ['site_id' => $this->site->id, 'day' => '2027-01-08', 'term' => 'hemmelig søk', 'clicks' => 3, 'impressions' => 9, 'position' => 2],
        ]);
        $this->site->forceFill(['share_token' => 'delt', 'is_public' => true])->save();

        $this->get('/stats/'.$this->site->public_id)->assertOk()->assertDontSee('hemmelig søk');
        $this->get('/shared/delt')->assertOk()->assertSee('hemmelig søk')->assertDontSee('/settings');
        $this->get('/delt/delt/sokeord')->assertRedirect('/shared/delt/search-terms');
        $this->get('/shared/delt/search-terms')->assertOk()->assertSee('hemmelig søk');

        $client = User::factory()->create(['account_id' => null])->fresh();
        $client->invitedSites()->attach($this->site);
        $this->actingAs($client)->get(route('search-terms', $this->site))->assertOk();
        $this->post(route('search.connect', $this->site))->assertForbidden();
        $this->delete(route('search.disconnect', $this->site))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('search-terms', $this->site))->assertNotFound();
    }

    public function test_the_choice_is_hidden_until_the_keys_are_set(): void
    {
        $this->actingAs($this->owner)->get(route('settings.google', $this->site))->assertSee('Koble til Google');
        config(['services.google' => ['client_id' => null, 'client_secret' => null]]);
        $this->get(route('settings', $this->site))->assertOk()->assertDontSee('Søkeord fra Google');
        $this->get(route('settings.google', $this->site))->assertNotFound();
        $this->post(route('search.connect', $this->site))->assertNotFound();
        $this->get(route('search-terms', $this->site))->assertNotFound();
    }

    private function startConnecting(): string
    {
        $address = $this->actingAs($this->owner)->post(route('search.connect', $this->site))->assertRedirect()->headers->get('Location');
        parse_str(parse_url($address, PHP_URL_QUERY), $query);
        $this->assertSame(['offline', 'openid email '.self::SCOPE], [$query['access_type'], $query['scope']]);

        return $query['state'];
    }

    private function connection(?Site $site = null): SearchConnection
    {
        return ($site ?? $this->site)->searchConnection()->create([
            'google_email' => 'kari@example.com', 'refresh_token' => 'varig-nokkel', 'property' => 'sc-domain:eksempel-rorlegger.example',
        ]);
    }

    /** Google with numbers for two days, answering as the real service does. */
    private function google(array $properties, string $scope = 'openid email '.self::SCOPE): void
    {
        $row = fn (string $key, int $clicks, int $impressions, float $position) => ['keys' => [$key], 'clicks' => $clicks, 'impressions' => $impressions, 'ctr' => $clicks / $impressions, 'position' => $position];
        $days = [
            '2027-01-07' => [[6, 60, 5], [$row('rørlegger askøy', 2, 10, 5), $row('2026', 2, 20, 8)]],
            '2027-01-08' => [[5, 50, 4], [$row('rørlegger askøy', 3, 30, 3)]],
        ];
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'kort', 'refresh_token' => 'varig-nokkel', 'scope' => $scope,
                'id_token' => 'a.'.rtrim(strtr(base64_encode(json_encode(['email' => 'kari@example.com'])), '+/', '-_'), '=').'.b']),
            'www.googleapis.com/webmasters/v3/sites' => Http::response(['siteEntry' => array_map(fn (string $url) => ['siteUrl' => $url, 'permissionLevel' => 'siteOwner'], $properties)]),
            'www.googleapis.com/webmasters/v3/sites/*' => function (Request $request) use ($row, $days) {
                $asked = array_filter($days, fn (string $day) => $day >= $request['startDate'] && $day <= $request['endDate'], ARRAY_FILTER_USE_KEY);

                return Http::response(array_filter(['rows' => $request['dimensions'] === ['date']
                    ? array_map(fn (string $day, array $numbers) => $row($day, ...$numbers[0]), array_keys($asked), $asked)
                    : array_merge(...array_column(array_values($asked), 1))]));
            },
        ]);
    }
}
