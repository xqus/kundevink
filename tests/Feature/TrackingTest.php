<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use App\Support\Format;
use App\Tracking\Geo;
use App\Tracking\HitProcessor;
use App\Tracking\Meta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.2 Mobile/15E148 Safari/604.1';

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-18 10:00:00');
        $this->site = Site::factory()->create();
    }

    private function hit(array $data = [], array $server = []): TestResponse
    {
        $body = json_encode($data + ['n' => $this->site->public_id, 'k' => 'visning', 'u' => 'https://www.eksempel-rorlegger.example/priser']);

        return $this->call('POST', '/h', server: $server + [
            'REMOTE_ADDR' => '203.0.113.77', 'HTTP_USER_AGENT' => self::IPHONE, 'HTTP_ACCEPT_LANGUAGE' => 'nb-NO,nb;q=0.9',
        ], content: $body);
    }

    private function process(): void
    {
        app(HitProcessor::class)->drain();
    }

    public function test_a_page_view_becomes_a_visit(): void
    {
        $response = $this->hit(['r' => 'https://www.google.no', 't' => 'Priser | Eksempel']);
        $response->assertNoContent();
        $this->assertEmpty($response->headers->getCookies());
        $this->process();

        $this->assertDatabaseHas('visits', [
            'site_id' => $this->site->id, 'day' => '2026-11-18', 'hour' => 11, 'entry_path' => '/priser', 'source' => 'Google', 'channel' => 'search',
            'device' => 'mobile', 'browser' => 'Safari', 'system' => 'iOS', 'language' => 'no', 'pageviews' => 1, 'leads' => 0,
        ]);
        $this->assertDatabaseHas('pages', ['path' => '/priser', 'title' => 'Priser | Eksempel']);
        $this->assertNotNull($this->site->fresh()->first_hit_at);
        $this->assertDatabaseCount('incoming_hits', 0);
    }

    private function metaByName(): array
    {
        return DB::table('events')->where('kind', 'action')->pluck('meta', 'name')->map(fn ($json) => Meta::read($json))->all();
    }

    public function test_any_hit_can_carry_meta(): void
    {
        $this->hit(['m' => ['sidetype' => 'produkt']]);
        $this->hit(['k' => 'kundevink', 'e' => 'telefon', 'm' => ['plassering' => 'footer nav', 'Type bygg' => ' Bad  og kjøkken ', 'antall' => 3, 'ny' => true]]);
        $this->hit(['k' => 'hendelse', 'e' => 'Prisliste', 'm' => ['plassering' => '']]);
        $this->hit(['k' => 'kundevink', 'e' => 'Uten']);
        $this->process();

        $this->assertSame(['sidetype' => 'produkt'], Meta::read(DB::table('events')->where('kind', 'pageview')->value('meta')));
        $this->assertEquals([
            'phone' => ['placement' => 'footer nav', 'type-bygg' => 'Bad og kjøkken', 'antall' => '3', 'ny' => 'true'],
            'Prisliste' => ['placement' => 'outside'],
            'Uten' => [],
        ], $this->metaByName());
    }

    public function test_english_and_older_names_are_stored_the_same_way(): void
    {
        $url = 'https://www.eksempel-rorlegger.example/priser';
        $meta = ['plan' => 'Pro'];
        $english = [
            ['type' => 'view', 'title' => 'Priser', 'referrer' => 'https://www.google.com'],
            ['type' => 'event', 'name' => 'phone', 'lead' => true, 'meta' => $meta + ['placement' => 'footer']],
            ['type' => 'event', 'name' => 'form', 'lead' => true, 'meta' => $meta + ['button' => 'Send']],
            ['type' => 'event', 'name' => 'Prisliste', 'lead' => 'nei', 'meta' => $meta],
            ['type' => 'time', 'seconds' => 12],
        ];
        $older = [
            ['k' => 'visning', 't' => 'Priser', 'r' => 'https://www.google.com'],
            ['k' => 'kundevink', 'e' => 'telefon', 'm' => $meta, 'p' => 'footer'],
            ['k' => 'kundevink', 'e' => 'skjema', 'm' => $meta, 'b' => 'Send'],
            ['k' => 'hendelse', 'e' => 'Prisliste', 'm' => $meta],
            ['k' => 'tid', 's' => 12],
        ];
        $stored = [];
        foreach ([$english, $older] as $i => $hits) {
            foreach ($hits as $hit) {
                $site = $i === 0 ? ['site' => $this->site->public_id, 'url' => $url] : ['n' => $this->site->public_id, 'u' => $url];
                $this->call('POST', '/h', server: ['REMOTE_ADDR' => "203.0.113.{$i}", 'HTTP_USER_AGENT' => self::IPHONE], content: json_encode($hit + $site))->assertNoContent();
            }
            $this->process();
            $visit = DB::table('visits')->orderByDesc('id')->first();
            $stored[] = [
                $visit->source, $visit->seconds, $visit->pageviews, $visit->leads,
                DB::table('events')->where('visit_id', $visit->id)->orderBy('id')->get(['kind', 'name', 'is_lead', 'path', 'meta'])->all(),
            ];
        }

        $this->assertEquals($stored[0], $stored[1]);
        $this->assertSame(['Google', 12, 1, 2], array_slice($stored[0], 0, 4));
        $this->assertSame(['', 'phone', 'form', 'Prisliste'], array_column($stored[0][4], 'name'));
        $this->assertSame([0, 1, 1, 0], array_column($stored[0][4], 'is_lead'));
    }

    public function test_a_hit_that_waited_while_names_changed_is_stored_with_the_new_ones(): void
    {
        $waiting = ['site_id' => $this->site->id, 'visitor' => md5('a'), 'at' => '2026-11-18 09:59:00', 'day' => '2026-11-18', 'hour' => 10, 'path' => '/', 'title' => '', 'seconds' => 0,
            'source' => 'Direkte', 'channel' => 'Søk', 'device' => 'Mobil', 'browser' => 'Facebook-appen', 'system' => 'iOS', 'language' => 'no', 'country' => '', 'city' => '', 'utm_source' => '', 'utm_medium' => '', 'utm_campaign' => ''];
        foreach ([['kind' => 'visning', 'name' => ''], ['kind' => 'kundevink', 'name' => 'telefon', 'meta' => ['plassering' => 'utenfor', 'plan' => 'a=b']]] as $hit) {
            DB::table('incoming_hits')->insert(['day' => '2026-11-18', 'payload' => json_encode($hit + $waiting)]);
        }
        $this->process();

        $this->assertDatabaseHas('visits', ['source' => 'direct', 'channel' => 'search', 'device' => 'mobile', 'browser' => 'Facebook app', 'pageviews' => 1, 'leads' => 1]);
        $this->assertEquals(['phone' => ['placement' => 'outside', 'plan' => 'a=b']], $this->metaByName());
    }

    public function test_an_ad_click_is_known_by_the_new_and_the_older_mark(): void
    {
        foreach (['ad', 'annonse'] as $i => $mark) {
            $this->hit(['u' => "https://eksempel-rorlegger.example/?{$mark}=1"], ['REMOTE_ADDR' => "203.0.113.{$i}"]);
        }
        $this->process();

        $this->assertSame(2, DB::table('visits')->where('channel', 'ads')->count());
    }

    public function test_hits_from_older_code_become_meta(): void
    {
        $this->hit();
        $this->hit(['k' => 'kundevink', 'e' => 'epost', 'p' => 'header <script> navn@example.com']);
        $this->hit(['k' => 'kundevink', 'e' => 'skjema', 'p' => '', 'b' => 'Send']);
        $this->hit(['k' => 'kundevink', 'e' => 'Feil type', 'p' => ['footer'], 'b' => ['Send']]);
        $this->process();

        $this->assertEquals(['email' => ['placement' => 'header'], 'form' => ['placement' => 'outside', 'button' => 'Send'], 'Feil type' => []], $this->metaByName());
    }

    public function test_meta_drops_personal_details_and_what_does_not_fit(): void
    {
        $this->hit();
        $this->hit(['k' => 'kundevink', 'e' => 'A', 'm' => [
            'adresse' => 'Fortsett som kari@example.com', 'nummer' => 'Ring 55 00 00 00', 'tall' => 4755000000, 'liste' => ['x'], 'tom' => ' ',
            'a"b' => 'x', '1' => 'x', str_repeat('a', 41) => 'x', 'pris' => '12 500 kr', 'lang' => str_repeat('å', 200),
        ]]);
        $this->hit(['k' => 'kundevink', 'e' => 'B', 'm' => array_fill_keys(array_map(fn ($letter) => "n-{$letter}", range('a', 'z')), 'x')]);
        $this->hit(['k' => 'kundevink', 'e' => 'C', 'm' => 'tekst']);
        $this->process();

        $meta = $this->metaByName();
        $this->assertEquals(['pris' => '12 500 kr', 'lang' => str_repeat('å', 100)], $meta['A']);
        $this->assertCount(10, $meta['B']);
        $this->assertSame([], $meta['C']);
    }

    public function test_a_lead_shows_its_meta_and_how_many_had_each_value(): void
    {
        foreach (['Send <b>', 'Få tilbud', 'Send <b>', null] as $i => $button) {
            $server = ['REMOTE_ADDR' => "203.0.113.{$i}"];
            $this->hit(server: $server);
            $this->hit(['k' => 'kundevink', 'e' => 'skjema', 'm' => ['knapp' => $button]], $server);
            // Steps of one form can have different buttons, so a visit still counts once.
            $this->hit(['k' => 'kundevink', 'e' => 'skjema', 'm' => ['knapp' => 'Neste']], $server);
            $this->hit(['k' => 'kundevink', 'e' => 'telefon', 'm' => ['plassering' => 'footer']], $server);
        }
        $this->process();

        $user = User::factory()->create(['account_id' => $this->site->account_id])->fresh();
        $event = DB::table('events')->where('name', 'form')->first();
        $base = "/sites/{$this->site->public_id}";
        $matches = fn ($meta) => $meta->map(fn ($rows) => $rows->pluck('leads', 'text')->all())->all() === ['button' => ['Send <b>' => 2, 'Få tilbud' => 1]];

        $this->actingAs($user)->get("{$base}/leads/{$event->day}/{$event->id}")->assertOk()
            ->assertViewHas('meta', $matches)->assertSee('«Send <b>»')->assertSee('Ikke registrert')->assertSee('Teller det første skjemaet');
        $this->get("{$base}/leads/{$event->day}/{$event->id}?period=yesterday")->assertOk()->assertSee('Ingen slike kundevink i perioden');
        $this->get("{$base}/leads?filter[lead]=form&period=7d")->assertOk()->assertViewHas('meta', $matches)
            ->assertSee("{$event->day}/{$event->id}?period=7d");
        $this->get("{$base}?filter[lead]=form")->assertOk()->assertViewHas('meta', $matches)->assertSee('Tekst på knappen');
        $this->get("{$base}?filter[meta]=placement%3Dfooter")->assertOk()->assertSee('<strong>Bunn</strong>', false);
    }

    public function test_the_live_map_shows_places_and_only_new_hits(): void
    {
        $bergen = ['country' => 'NO', 'city' => 'Bergen', 'spot' => [60.4, 5.3]];
        $this->mock(Geo::class)->shouldReceive('lookup')->andReturn($bergen, $bergen, ['country' => '', 'city' => '', 'spot' => null], $bergen);
        $user = User::factory()->create(['account_id' => $this->site->account_id])->fresh();
        $url = "/sites/{$this->site->public_id}/live/map";

        $this->hit();
        $this->hit(server: ['REMOTE_ADDR' => '203.0.113.78']);
        $this->hit(server: ['REMOTE_ADDR' => '203.0.113.79']);
        $this->process();
        $first = $this->actingAs($user)->getJson($url)->assertOk()->assertJson([
            'visitors' => 3,
            'places' => [['name' => 'Bergen', 'lat' => 60.4, 'lon' => 5.3, 'visitors' => 2], ['name' => 'Ukjent sted', 'lat' => null, 'visitors' => 1]],
        ])->assertJsonCount(3, 'hits');

        $this->hit(['k' => 'kundevink', 'e' => 'telefon']);
        $this->process();
        $second = $this->getJson("{$url}?after={$first['cursor']}")->assertJsonCount(1, 'hits')
            ->assertJson(['hits' => [['name' => 'Bergen', 'lat' => 60.4, 'text' => 'Trykket på telefonnummer', 'time' => '11.00']]]);
        $this->assertStringContainsString('/leads/', $second['hits'][0]['lead']);
        $this->getJson("{$url}?after={$second['cursor']}")->assertJsonCount(0, 'hits')->assertJson(['cursor' => $second['cursor']]);

        $this->hit(['u' => 'https://eksempel-rorlegger.example/kontakt']);
        $this->process();
        $this->assertSame(['/priser', '/priser', 'Trykket på telefonnummer', '/kontakt'], array_column($this->getJson($url)->json('hits'), 'text'));
        $this->hit(['u' => 'https://eksempel-rorlegger.example/'], ['REMOTE_ADDR' => '203.0.113.78']);
        $this->process();
        $live = $this->getJson($url)->assertJsonFragment(['page' => '/', 'page_title' => 'Forsiden'])->json();
        $this->assertContains(['/', 'Forsiden'], array_map(fn ($hit) => [$hit['text'], $hit['page_title']], $live['hits']));
        $this->assertContains(['Trykket på telefonnummer', null], array_map(fn ($hit) => [$hit['text'], $hit['page_title']], $live['hits']));

        $this->travel(6)->minutes();
        $this->getJson($url)->assertJson(['visitors' => 0, 'places' => []]);
        $this->actingAs(User::factory()->create()->fresh())->getJson($url)->assertNotFound();
    }

    public function test_a_session_has_its_own_page_with_where_each_click_was(): void
    {
        $nowhere = ['country' => '', 'city' => '', 'spot' => null];
        $this->mock(Geo::class)->shouldReceive('lookup')->andReturn($nowhere, ['country' => 'NO', 'city' => 'Bergen', 'spot' => [60.4, 5.3]]);
        $user = User::factory()->create(['account_id' => $this->site->account_id])->fresh();
        $this->hit();
        $this->hit(['k' => 'kundevink', 'e' => 'Så på tilbudet', 'm' => ['placement' => 'main aside']]);
        $this->process();

        $visit = DB::table('visits')->first();
        $event = DB::table('events')->where('is_lead', true)->first();
        $page = "/sites/{$this->site->public_id}/sessions/{$visit->day}/{$visit->id}";
        $name = Format::session($visit->id);
        $this->assertSame(['Arctic Otter 340', 'Cosmic Lynx 341'], [Format::session(340), Format::session(341)]);
        $this->actingAs($user)->get($page)->assertOk()->assertSee($name)
            ->assertSee('Bergen, Norge')->assertSee('Hovedinnhold › Sidefelt')
            ->assertSee(route('leads.show', [$this->site, $event->day, $event->id]));
        $address = '<span title="/priser">/priser</span>';
        $link = 'href="https://'.$this->site->domain.'/priser" target="_blank" rel="noopener noreferrer"';
        $this->get($page)->assertDontSee($address, false)->assertSee($link, false);
        DB::table('pages')->updateOrInsert(['site_id' => $this->site->id, 'path' => '/priser'], ['title' => 'Våre priser']);
        $this->get($page)->assertSee('Våre priser')->assertSee($address, false)->assertSee($link, false);
        $this->get("/sites/{$this->site->public_id}/sessions")->assertSee($page)->assertSee($name);
        $this->get("/sites/{$this->site->public_id}/leads/{$event->day}/{$event->id}")->assertSee($name);
        $this->getJson("/sites/{$this->site->public_id}/live/map")
            ->assertJson(['places' => [['name' => 'Bergen', 'sessions' => 1]], 'sessions' => [['session' => $visit->id, 'title' => $name, 'url' => url($page), 'page' => '/priser', 'name' => 'Bergen']]]);

        $other = Site::factory()->create(['account_id' => $this->site->account_id, 'domain' => 'annet.example']);
        $this->get("/sites/{$other->public_id}/sessions/{$visit->day}/{$visit->id}")->assertNotFound();
        $this->actingAs(User::factory()->create()->fresh())->get($page)->assertNotFound();
    }

    public function test_a_link_to_a_page_never_leaves_the_site(): void
    {
        $start = 'https://'.$this->site->domain.'/';
        foreach (['/' => '', '/om oss/blåbær' => 'om%20oss/bl%C3%A5b%C3%A6r', '@evil.example' => '%40evil.example', '.evil.example' => '.evil.example', '//evil.example' => 'evil.example', '/a?b#c' => 'a%3Fb%23c', 'javascript:alert(1)' => 'javascript%3Aalert%281%29'] as $path => $rest) {
            $this->assertSame($start.$rest, $this->site->pageUrl($path));
        }
    }

    public function test_the_ip_address_is_never_stored(): void
    {
        $this->hit();
        $this->hit(['k' => 'kundevink', 'e' => 'telefon']);
        $stored = json_encode(DB::table('incoming_hits')->get());
        $this->process();
        foreach (['visits', 'events', 'pages', 'daily_salts', 'cache'] as $table) {
            $stored .= json_encode(DB::table($table)->get());
        }

        $this->assertStringNotContainsString('203.0.113.77', $stored);
        $this->assertStringNotContainsString('iPhone OS', $stored);
    }

    public function test_the_same_browser_gets_a_new_code_every_day(): void
    {
        $this->hit();
        $this->travel(1)->days();
        $this->hit();
        $this->process();

        $this->assertCount(2, DB::table('visits')->distinct()->pluck('visitor'));
    }

    public function test_the_day_changes_at_midnight_in_norway(): void
    {
        $this->travelTo('2026-11-18 23:30:00');
        $this->hit();
        $this->process();

        $this->assertDatabaseHas('visits', ['day' => '2026-11-19', 'hour' => 0]);
    }

    public function test_each_site_counts_days_in_its_own_time_zone(): void
    {
        $abroad = Site::factory()->create(['timezone' => 'America/Los_Angeles', 'domain' => 'example.com', 'rolled_through' => '2026-11-17']);
        $this->site->update(['rolled_through' => '2026-11-17']);
        $this->travelTo('2026-11-19 03:30:00');
        $this->hit();
        $this->hit(['n' => $abroad->public_id, 'u' => 'https://example.com/']);
        $this->process();
        $this->assertDatabaseHas('visits', ['site_id' => $this->site->id, 'day' => '2026-11-19', 'hour' => 4]);
        $this->assertDatabaseHas('visits', ['site_id' => $abroad->id, 'day' => '2026-11-18', 'hour' => 19]);

        // The day is not over in the west, so its total and its salt must wait.
        $this->artisan('stats:maintain')->assertSuccessful();
        $this->assertSame('2026-11-18', $this->site->fresh()->rolled_through);
        $this->assertSame('2026-11-17', $abroad->fresh()->rolled_through);
        $this->assertDatabaseHas('daily_salts', ['day' => '2026-11-18']);

        $this->travelTo('2026-11-19 08:30:00');
        $this->artisan('stats:maintain')->assertSuccessful();
        $this->assertSame('2026-11-18', $abroad->fresh()->rolled_through);
        $this->assertDatabaseMissing('daily_salts', ['day' => '2026-11-18']);

        // Moved further west, where it is the 18th again.
        $abroad->fresh()->update(['timezone' => 'Pacific/Honolulu']);
        $this->assertSame('2026-11-17', $abroad->fresh()->rolled_through);
    }

    public function test_addresses_names_and_languages_from_other_countries(): void
    {
        $this->site->update(['domain' => Site::normaliseDomain('https://Пример.рф')]);
        $this->hit([
            'u' => 'https://xn--e1afmkfd.xn--p1ai/'.rawurlencode('услуги').'/', 'r' => 'https://xn--bcher-kva.example', 't' => '料金｜例',
            'm' => ['शहर' => 'दिल्ली', 'phone' => '٠٢٠ ٧٩٤٦ ٠٩٥٨', 'local' => '(555) 010-9999', 'email' => 'a＠example.com', 'button' => '送信する'],
        ], ['HTTP_ACCEPT_LANGUAGE' => 'fil-PH,en;q=0.8'])->assertNoContent();
        $this->process();

        $this->assertSame('пример.рф', $this->site->host);
        $this->assertDatabaseHas('visits', ['entry_path' => '/услуги', 'source' => 'bücher.example', 'language' => 'fil']);
        $this->assertEquals(['शहर' => 'दिल्ली', 'button' => '送信する'], json_decode(DB::table('events')->value('meta'), true));
    }

    public function test_pages_within_half_an_hour_belong_to_one_visit(): void
    {
        $this->hit(['r' => 'https://l.facebook.com']);
        $this->travel(20)->minutes();
        $this->hit(['u' => 'https://eksempel-rorlegger.example/kontakt/', 'r' => 'https://eksempel-rorlegger.example']);
        $this->process();
        $this->assertDatabaseCount('visits', 1);
        $this->assertDatabaseHas('visits', ['pageviews' => 2, 'entry_path' => '/priser', 'exit_path' => '/kontakt', 'source' => 'Facebook']);

        $this->travel(31)->minutes();
        $this->hit();
        $this->process();
        $this->assertDatabaseCount('visits', 2);
    }

    public function test_a_late_phone_click_keeps_its_source(): void
    {
        $this->hit(['r' => 'https://www.google.com']);
        $this->travel(2)->hours();
        $this->hit(['k' => 'kundevink', 'e' => 'telefon']);
        $this->process();

        $this->assertDatabaseCount('visits', 1);
        $this->assertDatabaseHas('visits', ['source' => 'Google', 'leads' => 1]);
    }

    public function test_the_same_action_counts_once_per_visit(): void
    {
        $this->hit();
        $this->hit(['k' => 'kundevink', 'e' => 'telefon']);
        $this->hit(['k' => 'kundevink', 'e' => 'telefon']);
        $this->hit(['k' => 'kundevink', 'e' => 'Bestilte befaring']);
        $this->process();

        $this->assertDatabaseHas('visits', ['leads' => 2]);
        $this->assertDatabaseHas('events', ['name' => 'phone', 'kind' => 'repeat', 'is_lead' => false]);
        $this->assertSame(['phone', 'Bestilte befaring'], DB::table('events')->where('is_lead', true)->orderBy('id')->pluck('name')->all());
    }

    public function test_other_events_are_not_leads(): void
    {
        $this->hit(['k' => 'hendelse', 'e' => 'Lastet ned prisliste']);
        $this->process();

        $this->assertDatabaseHas('events', ['name' => 'Lastet ned prisliste', 'is_lead' => false]);
        $this->assertDatabaseHas('visits', ['leads' => 0]);
    }

    public function test_time_is_added_to_the_visit(): void
    {
        $this->hit();
        $this->hit(['k' => 'tid', 's' => 40]);
        $this->hit(['k' => 'tid', 's' => 999999]);
        $this->process();

        $this->assertDatabaseHas('visits', ['seconds' => 1840, 'pageviews' => 1]);
    }

    public function test_only_campaign_tags_are_kept_from_the_address(): void
    {
        $this->hit(['u' => 'https://eksempel-rorlegger.example/p%C3%A5melding?utm_source=nyhetsbrev&utm_medium=email&epost=kari@example.com']);
        $this->process();

        $this->assertDatabaseHas('visits', ['entry_path' => '/påmelding', 'utm_source' => 'nyhetsbrev', 'channel' => 'email', 'source' => 'nyhetsbrev']);
        $this->assertStringNotContainsString('kari@', json_encode(DB::table('visits')->get()));
    }

    #[DataProvider('rejected')]
    public function test_bad_hits_are_turned_away(array $data, array $server, int $status): void
    {
        $this->hit($data, $server)->assertStatus($status);
        $this->assertDatabaseCount('incoming_hits', 0);
    }

    public static function rejected(): array
    {
        return [
            'unknown site' => [['n' => 'finnesikke'], [], 404],
            'another domain' => [['u' => 'https://andre.example/'], [], 422],
            'lookalike domain' => [['u' => 'https://falsk-eksempel-rorlegger.example/'], [], 422],
            'unknown kind' => [['k' => 'slett'], [], 422],
            'not text' => [['u' => ['a']], [], 422],
            'crawler' => [[], ['HTTP_USER_AGENT' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'], 204],
        ];
    }

    public function test_one_damaged_hit_does_not_stop_the_rest(): void
    {
        DB::table('incoming_hits')->insert(['day' => '2026-11-18', 'payload' => '{"kind":"visning"}']);
        $this->hit();
        $this->process();

        $this->assertDatabaseCount('visits', 1);
        $this->assertSame(1, DB::table('incoming_hits')->whereNotNull('failed_at')->count());
    }

    public function test_a_row_in_a_list_shows_the_meta_of_that_row_only(): void
    {
        $user = User::factory()->create(['account_id' => $this->site->account_id])->fresh();
        $this->hit(['m' => ['type' => 'pris']]);
        $this->hit(['k' => 'kundevink', 'e' => 'telefon', 'm' => ['placement' => 'footer']]);
        $this->hit(['k' => 'kundevink', 'e' => 'epost', 'm' => ['placement' => 'header']]);
        $this->hit(['k' => 'hendelse', 'e' => 'Lastet ned', 'm' => ['placement' => 'aside']]);
        $this->hit(['k' => 'kundevink', 'e' => 'telefon'], ['REMOTE_ADDR' => '203.0.113.80']);
        $this->process();
        $base = "/sites/{$this->site->public_id}/details";

        $this->actingAs($user)->get("{$base}/lead?row=phone")->assertOk()
            ->assertSeeInOrder(['Bunn', '1', 'Ikke registrert', '1'])->assertDontSee('Topp')->assertDontSee('Sidefelt')->assertDontSee('<html', false)
            ->assertSee('50')->assertSee('Mest: 2 onsdag 18. november');
        $this->get("{$base}/lead?row=phone&period=today")->assertSee('Antall per time')->assertSee('Mest: 2 kl. 11–12');
        $this->get("{$base}/page?row=/priser&period=12m")->assertSee('Besøkende per uke');
        $this->get("{$base}/city?row=&period=today")->assertSee('Besøkende per time');
        $this->get("{$base}/event?row=Lastet+ned")->assertSee('Sidefelt')->assertDontSee('Bunn');
        $this->get("{$base}/page?row=/priser")->assertSee('Type')->assertSee('Bunn')->assertSee('Topp');
        $this->get("{$base}/page?row=/finnes-ikke")->assertOk()->assertSee('Ingen meta');
        $this->get("{$base}/meta?key=placement")->assertOk()->assertSee('Sidefelt')->assertDontSee('pris</a>', false);
        $this->get("{$base}/lead")->assertSee("/sites/{$this->site->public_id}?filter%5Blead%5D=phone", false);
        $this->actingAs(User::factory()->create()->fresh())->get("{$base}/lead?row=phone")->assertNotFound();
    }

    public function test_cities_have_the_flag_of_their_country(): void
    {
        $this->mock(Geo::class)->shouldReceive('lookup')->andReturn(['country' => 'DK', 'city' => 'Aarhus', 'spot' => [56.2, 10.2]], ['country' => '', 'city' => '', 'spot' => null]);
        $this->hit();
        $this->hit([], ['REMOTE_ADDR' => '203.0.113.81']);
        $this->process();

        $this->actingAs(User::factory()->create(['account_id' => $this->site->account_id])->fresh())
            ->get("/sites/{$this->site->public_id}/details/city")->assertOk()
            ->assertSee('flags/dk.svg')->assertSee('unknown-country.svg');
    }
}
