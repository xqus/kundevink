<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use App\Tracking\HitProcessor;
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
            'site_id' => $this->site->id, 'day' => '2026-11-18', 'hour' => 11, 'entry_path' => '/priser', 'source' => 'Google', 'channel' => 'Søk',
            'device' => 'Mobil', 'browser' => 'Safari', 'system' => 'iOS', 'language' => 'no', 'pageviews' => 1, 'kundevink' => 0,
        ]);
        $this->assertDatabaseHas('pages', ['path' => '/priser', 'title' => 'Priser | Eksempel']);
        $this->assertNotNull($this->site->fresh()->first_hit_at);
        $this->assertDatabaseCount('incoming_hits', 0);
    }

    public function test_a_kundevink_remembers_which_part_of_the_page_was_used(): void
    {
        $this->hit();
        $this->hit(['k' => 'kundevink', 'e' => 'telefon', 'p' => 'footer nav']);
        $this->hit(['k' => 'kundevink', 'e' => 'epost', 'p' => 'header <script> navn@example.com']);
        $this->hit(['k' => 'kundevink', 'e' => 'Utenfor', 'p' => '']);
        $this->hit(['k' => 'kundevink', 'e' => 'Uten felt']);
        $this->hit(['k' => 'kundevink', 'e' => 'Feil type', 'p' => ['footer']]);
        $this->process();

        $places = DB::table('events')->where('is_kundevink', true)->pluck('place', 'name')->all();
        $this->assertSame(['telefon' => 'footer nav', 'epost' => 'header', 'Utenfor' => '', 'Uten felt' => null, 'Feil type' => null], $places);

        $user = User::factory()->create(['account_id' => $this->site->account_id])->fresh();
        $events = DB::table('events')->where('is_kundevink', true)->pluck('id', 'name');
        $url = "/n/{$this->site->public_id}/kundevink";
        $this->actingAs($user)->get($url)->assertOk()->assertSee("{$url}/2026-11-18/{$events['telefon']}");
        $this->get("{$url}/2026-11-18/{$events['telefon']}")->assertOk()->assertSee('Trykket på telefonnummer')->assertSee('Bunn › Meny')->assertSee('<footer> <nav>');
        $this->get("{$url}/2026-11-18/{$events['Uten felt']}")->assertOk()->assertSee('Ikke registrert');
        $this->get("{$url}/2026-11-17/{$events['telefon']}")->assertNotFound();
        $this->get("{$url}/2026-99-99/{$events['telefon']}")->assertNotFound();

        $other = Site::factory()->create(['account_id' => $this->site->account_id]);
        $this->get("/n/{$other->public_id}/kundevink/2026-11-18/{$events['telefon']}")->assertNotFound();
    }

    public function test_the_text_on_the_submit_button_is_shown_without_personal_details(): void
    {
        $this->hit();
        $this->hit(['k' => 'kundevink', 'e' => 'skjema', 'b' => ' Send <b>forespørsel ']);
        $this->hit(['k' => 'kundevink', 'e' => 'Med adresse', 'b' => 'Fortsett som kari@example.com']);
        $this->hit(['k' => 'kundevink', 'e' => 'Med nummer', 'b' => 'Ring meg på 55 00 00 00']);
        $this->hit(['k' => 'kundevink', 'e' => 'Feil type', 'b' => ['Send']]);
        $this->hit(['k' => 'kundevink', 'e' => 'Uten felt']);
        $this->process();

        $buttons = DB::table('events')->where('is_kundevink', true)->pluck('button', 'name')->all();
        $this->assertSame(['skjema' => 'Send <b>forespørsel', 'Med adresse' => null, 'Med nummer' => null, 'Feil type' => null, 'Uten felt' => null], $buttons);

        $user = User::factory()->create(['account_id' => $this->site->account_id])->fresh();
        $events = DB::table('events')->where('is_kundevink', true)->get()->keyBy('name');
        $url = "/n/{$this->site->public_id}/kundevink";
        $this->actingAs($user)->get($url)->assertOk()->assertSee('«Send <b>forespørsel»');
        $this->get("{$url}/{$events['skjema']->day}/{$events['skjema']->id}")->assertOk()->assertSee('«Send <b>forespørsel»');
        $this->get("{$url}/{$events['Uten felt']->day}/{$events['Uten felt']->id}")->assertOk()->assertDontSee('Tekst på knappen');
    }

    public function test_a_form_shows_how_many_were_sent_with_each_button_text(): void
    {
        foreach (['Send', 'Få tilbud', 'Send', null] as $i => $button) {
            $server = ['REMOTE_ADDR' => "203.0.113.{$i}"];
            $this->hit(server: $server);
            $this->hit(['k' => 'kundevink', 'e' => 'skjema', 'b' => $button], $server);
            // Steps of one form can have different buttons, so a visit still counts once.
            $this->hit(['k' => 'kundevink', 'e' => 'skjema', 'b' => 'Neste'], $server);
        }
        $this->hit(['k' => 'kundevink', 'e' => 'telefon']);
        $this->process();

        $user = User::factory()->create(['account_id' => $this->site->account_id])->fresh();
        $events = DB::table('events')->where('is_kundevink', true)->get()->keyBy('name');
        $url = "/n/{$this->site->public_id}/kundevink";
        $matches = fn ($buttons) => $buttons->map(fn ($row) => [$row->button, (int) $row->actions])->all() === [['Send', 2], [null, 1], ['Få tilbud', 1]];

        $this->actingAs($user)->get("{$url}/{$events['skjema']->day}/{$events['skjema']->id}")->assertOk()->assertViewHas('buttons', $matches)->assertSee('Tekst på knappen');
        $this->get("{$url}?filter[kundevink]=skjema")->assertOk()->assertViewHas('buttons', $matches);
        $this->get("{$url}/{$events['telefon']->day}/{$events['telefon']->id}")->assertOk()->assertDontSee('Tekst på knappen');
    }

    public function test_a_kundevink_shows_how_many_came_from_each_part_of_the_page(): void
    {
        foreach (['footer', 'footer', 'header nav', null] as $i => $place) {
            $server = ['REMOTE_ADDR' => "203.0.113.{$i}"];
            $this->hit(server: $server);
            $this->hit(['k' => 'kundevink', 'e' => 'telefon'] + ($place === null ? [] : ['p' => $place]), $server);
            // The same action again counts once, where it happened first.
            $this->hit(['k' => 'kundevink', 'e' => 'telefon', 'p' => 'aside'], $server);
            $this->hit(['k' => 'kundevink', 'e' => 'epost', 'p' => 'main'], $server);
        }
        $this->process();

        $expected = ['footer' => 2, '' => 1, 'header nav' => 1];
        $matches = fn ($places) => $places->pluck('actions', 'place')->map(fn ($count) => (int) $count)->all() == $expected;
        $user = User::factory()->create(['account_id' => $this->site->account_id])->fresh();
        $event = DB::table('events')->where('name', 'telefon')->first();
        $url = "/n/{$this->site->public_id}/kundevink";

        $this->actingAs($user)->get("{$url}/{$event->day}/{$event->id}")->assertOk()->assertViewHas('places', $matches)->assertSee('Ikke registrert');
        $this->get("{$url}/{$event->day}/{$event->id}?periode=igar")->assertOk()->assertSee('Ingen slike kundevink i perioden');
        $this->get("{$url}?filter[kundevink]=telefon&periode=7d")->assertOk()->assertViewHas('places', $matches)
            ->assertSee("{$event->day}/{$event->id}?periode=7d");
        $this->get($url)->assertOk()->assertViewHas('places', null);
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
        $this->assertDatabaseHas('visits', ['source' => 'Google', 'kundevink' => 1]);
    }

    public function test_the_same_action_counts_once_per_visit(): void
    {
        $this->hit();
        $this->hit(['k' => 'kundevink', 'e' => 'telefon']);
        $this->hit(['k' => 'kundevink', 'e' => 'telefon']);
        $this->hit(['k' => 'kundevink', 'e' => 'Bestilte befaring']);
        $this->process();

        $this->assertDatabaseHas('visits', ['kundevink' => 2]);
        $this->assertSame(['telefon', 'Bestilte befaring'], DB::table('events')->where('is_kundevink', true)->orderBy('id')->pluck('name')->all());
    }

    public function test_other_events_are_not_kundevink(): void
    {
        $this->hit(['k' => 'hendelse', 'e' => 'Lastet ned prisliste']);
        $this->process();

        $this->assertDatabaseHas('events', ['name' => 'Lastet ned prisliste', 'is_kundevink' => false]);
        $this->assertDatabaseHas('visits', ['kundevink' => 0]);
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

        $this->assertDatabaseHas('visits', ['entry_path' => '/påmelding', 'utm_source' => 'nyhetsbrev', 'channel' => 'E-post', 'source' => 'nyhetsbrev']);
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
}
