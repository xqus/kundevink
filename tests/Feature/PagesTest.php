<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use App\Notifications\SetPassword;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_opens_with_example_data(): void
    {
        $this->travelTo('2026-11-18 16:00:00');
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::firstWhere('email', 'kari@example.com'));
        $site = Site::first();
        $base = '/n/'.$site->public_id;

        foreach (['', '/live', '/kundevink', '/okter', '/mandagsmail', '/mandagsmail/visning', '/innstillinger', '/detaljer/land', '/detaljer/sprak', '/detaljer/meta', '/search-terms', '/search-terms?rad=akutt+r%C3%B8rlegger'] as $page) {
            $this->get($base.$page)->assertOk();
        }
        foreach (['periode=idag', 'periode=igar', 'periode=12m&mot=ifjor', 'fra=2026-06-01&til=2026-06-01', 'filter[henviser]=Google&filter[kilde]=', 'filter[side]=/priser&periode=12m', 'filter[kundevink]=skjema&periode=idag', 'filter[meta]=sidetype%3Dtjeneste', 'filter[meta]=', 'filter=tull&periode[]=x&fra[]=1', 'mot=ingen'] as $query) {
            $this->get("$base?$query")->assertOk();
        }
        $this->get('/konto')->assertOk();
        $this->get('/oversikt')->assertRedirect(route('dashboard', $site));

        $this->actingAs(User::firstWhere('email', 'byra@example.com'));
        $this->get('/oversikt?sorter=endring')->assertOk()->assertSee('Fjordvik Rør')->assertSee('Hent sporingskode');
        $this->get('/konto')->assertOk();
        $this->get('/nettsteder/nytt')->assertOk();
    }

    public function test_public_pages(): void
    {
        foreach (['/', '/personvern', '/logg-inn', '/glemt-passord'] as $page) {
            $this->get($page)->assertOk();
        }
        config(['kundevink.registration' => false]);
        $this->get('/registrer')->assertNotFound();
        $this->post('/registrer')->assertNotFound();
        $this->get('/oversikt')->assertRedirect('/logg-inn');
    }

    public function test_the_product_name_comes_from_the_config(): void
    {
        config(['app.name' => 'Prøvenavn']);

        foreach (['/', '/personvern', '/logg-inn'] as $page) {
            $this->get($page)->assertSee('Prøvenavn')->assertDontSee('Tvinkle');
        }
        $mail = (new SetPassword('kode'))->toMail(User::factory()->create()->fresh());
        $this->assertSame('Prøvenavn', $mail->from[1]);
        $this->assertStringContainsString('nytt passord til Prøvenavn', (string) $mail->render());
    }

    public function test_the_demo_page_runs_the_script_with_the_chosen_site(): void
    {
        $this->get('/demo')->assertOk()->assertDontSee('data-site=', false);
        $this->get('/demo?nettsted=abc123def456')->assertOk()->assertSee('data-site="abc123def456"', false);
        $this->get('/demo?'.http_build_query(['nettsted' => '<script defer src="https://x.example/k.js" data-nettsted="abc123def456"></script>']))
            ->assertRedirect('/demo?nettsted=abc123def456');
        $this->get('/demo?'.http_build_query(['nettsted' => '"><script>alert(1)</script>']))->assertOk()
            ->assertSee('Fant ingen ID')->assertDontSee('alert(1)', false);
        $this->get('/demo/takk?nettsted=abc123def456')->assertOk()->assertSee('data-site-event-view', false);
        $this->assertEmpty($this->get('/demo')->headers->getCookies());
        $this->get('/demo')->assertHeader('X-Robots-Tag', 'noindex');
        $this->get('/hjelp/kundevink/meta')->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_open_pages_set_no_cookies(): void
    {
        foreach (['/', '/personvern'] as $page) {
            $this->assertSame([], $this->get($page)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->headers->getCookies());
        }
        $this->actingAs(User::factory()->create()->fresh())->get('/logg-inn')->assertRedirect('/oversikt');
    }

    public function test_prices_are_hidden_until_all_are_decided(): void
    {
        config(['kundevink.prices' => ['business' => 100, 'agency' => null, 'agency_sites' => 5]]);
        $this->get('/')->assertOk()->assertDontSee('id="pris"', false)->assertDontSee('#pris');

        config(['kundevink.prices' => ['business' => 100, 'agency' => 300, 'agency_sites' => 5]]);
        $this->get('/')->assertSee('id="pris"', false)->assertSee('300 kr')->assertSee('Opptil 5 nettsteder');
    }

    public function test_the_terms_are_hidden_until_the_company_is_known(): void
    {
        config(['kundevink.provider' => ['name' => null, 'number' => null, 'email' => null], 'kundevink.registration' => true]);
        $this->get('/terms')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('/terms');
        $this->get(route('register'))->assertOk()->assertDontSee('vilkårene');

        config(['kundevink.provider' => ['name' => 'Eksempel AS', 'number' => '999 999 999', 'email' => 'post@eksempel.example']]);
        $terms = $this->get('/terms')->assertOk()->assertSee('Eksempel AS')->assertHeaderMissing('X-Robots-Tag');
        $this->assertEmpty($terms->headers->getCookies());
        $this->get('/sitemap.xml')->assertSee('/terms');
        $this->get(route('register'))->assertSee(route('terms'));
    }

    public function test_login_is_limited_per_email_address(): void
    {
        $login = fn (string $email) => $this->post('/logg-inn', ['email' => $email, 'password' => 'feil']);
        foreach (range(1, 5) as $attempt) {
            $login('kari@example.com')->assertSessionHasErrors('email');
        }
        $login('Kari@example.com')->assertTooManyRequests();
        $login('ola@example.com')->assertSessionHasErrors('email');
    }

    public function test_the_site_menu_lists_only_sites_the_user_may_see(): void
    {
        $user = User::factory()->agency()->create()->fresh();
        [$site, $other] = Site::factory()->count(2)->create(['account_id' => $user->account_id]);
        $hidden = Site::factory()->create();

        $this->actingAs($user)->get('/n/'.$site->public_id)->assertOk()
            ->assertSee(route('dashboard', $other))->assertDontSee(route('dashboard', $hidden));
    }

    public function test_a_business_can_add_and_switch_between_several_sites(): void
    {
        $user = User::factory()->create()->fresh();
        $first = Site::factory()->create(['account_id' => $user->account_id]);
        $this->actingAs($user)->get('/n/'.$first->public_id)->assertSee(route('sites.create'))->assertDontSee('Alle nettsteder');

        $this->post('/nettsteder', ['name' => 'Nummer to', 'domain' => 'nummer-to.example', 'timezone' => 'Europe/London'])->assertSessionHasNoErrors();
        $second = Site::firstWhere('domain', 'nummer-to.example');
        $this->get("/n/{$second->public_id}")->assertSee('Storbritannia');
        $this->post('/nettsteder', ['name' => 'x', 'domain' => 'x.example', 'timezone' => 'Mars/Olympus'])->assertSessionHasErrors('timezone');

        $this->get('/n/'.$first->public_id)->assertSee(route('dashboard', $second))->assertSee('Alle nettsteder');
        $this->get('/oversikt')->assertOk()->assertSee($first->domain)->assertSee($second->domain)
            ->assertSee('Ingen besøk ennå')->assertDontSee('<svg class="sparkline"', false);
    }

    public function test_an_invited_client_is_not_offered_to_add_sites(): void
    {
        $client = User::factory()->create(['account_id' => null])->fresh();
        $sites = Site::factory()->count(2)->create();
        $client->invitedSites()->attach($sites);

        $this->actingAs($client)->get('/n/'.$sites[0]->public_id)
            ->assertSee(route('dashboard', $sites[1]))->assertDontSee(route('sites.create'));
    }

    public function test_nobody_reaches_another_accounts_site(): void
    {
        $site = Site::factory()->create();
        $this->actingAs(User::factory()->agency()->create());

        foreach (['', '/kundevink', '/okter', '/mandagsmail', '/innstillinger'] as $page) {
            $this->get('/n/'.$site->public_id.$page)->assertNotFound();
        }
        $this->delete('/n/'.$site->public_id.'/innstillinger', ['confirm' => $site->domain])->assertNotFound();
        $this->assertModelExists($site);
    }

    public function test_an_agency_invites_a_client_who_can_look_but_not_change(): void
    {
        Notification::fake();
        $agency = User::factory()->agency('Nordlys Web')->create()->fresh();
        $site = Site::factory()->create(['account_id' => $agency->account_id]);
        $hidden = Site::factory()->create(['account_id' => $agency->account_id, 'domain' => 'annen.example']);

        $this->actingAs($agency)->post("/n/{$site->public_id}/innstillinger/kunder", ['name' => 'Kari', 'email' => 'Kari@Fjordvik.example', 'report' => 1])->assertSessionHasNoErrors();
        $client = User::firstWhere('email', 'kari@fjordvik.example');
        $link = null;
        Notification::assertSentTo($client, SetPassword::class, function ($notification) use ($client, &$link) {
            $mail = $notification->toMail($client);
            $link = $mail->actionUrl;
            $html = (string) $mail->render();
            $this->assertStringContainsString('Nordlys Web', $html);
            $this->assertStringNotContainsString(config('app.name'), $html);

            return $mail->from[1] === 'Nordlys Web';
        });
        $this->assertDatabaseHas('report_recipients', ['email' => 'kari@fjordvik.example', 'site_id' => $site->id]);

        // The client chooses a password from the invitation.
        auth()->logout();
        $this->get($link)->assertOk()->assertSee('name="invitation"', false);
        preg_match('#nytt-passord/([^?]+)#', $link, $token);
        $this->post('/nytt-passord', ['token' => $token[1], 'email' => $client->email, 'password' => 'et-langt-passord', 'invitation' => 1])->assertRedirect('/oversikt');
        $this->assertAuthenticatedAs($client);

        $this->get("/n/{$site->public_id}")->assertOk()->assertSee('Nordlys Web')->assertDontSee('Innstillinger');
        $this->get("/n/{$site->public_id}/mandagsmail")->assertOk()->assertDontSee('Mottakere');
        $this->get("/n/{$site->public_id}/innstillinger")->assertForbidden();
        $this->patch("/n/{$site->public_id}/innstillinger", ['name' => 'x', 'domain' => 'x.no'])->assertForbidden();
        $this->post('/nettsteder', ['name' => 'x', 'domain' => 'x.no'])->assertForbidden();
        $this->patch('/konto', ['name' => 'x'])->assertForbidden();
        $this->get("/n/{$hidden->public_id}")->assertNotFound();
    }

    public function test_a_business_invites_someone_who_can_only_look(): void
    {
        Notification::fake();
        $owner = User::factory()->create()->fresh();
        [$site, $hidden] = Site::factory()->count(2)->create(['account_id' => $owner->account_id]);
        $invite = fn () => $this->actingAs($owner)->post("/n/{$site->public_id}/innstillinger/kunder", ['name' => 'Per', 'email' => 'per@example.com']);

        $first = $invite()->assertSessionHasNoErrors()->getSession()->get('invitation_link');
        $guest = User::firstWhere('email', 'per@example.com');
        Notification::assertSentTo($guest, SetPassword::class, fn ($notification) => $notification->toMail($guest)->from[1] === config('app.name'));
        $this->assertDatabaseMissing('report_recipients', ['email' => 'per@example.com']);

        // Inviting again gives a new link, until the person has chosen a password.
        $link = $invite()->assertSessionHasNoErrors()->getSession()->get('invitation_link');
        $this->assertNotSame($first, $link);
        auth()->logout();
        preg_match('#nytt-passord/([^?]+)#', $link, $token);
        $this->post('/nytt-passord', ['token' => $token[1], 'email' => $guest->email, 'password' => 'et-langt-passord', 'invitation' => 1])->assertRedirect('/oversikt');
        $this->get("/n/{$site->public_id}")->assertOk();
        $this->get("/n/{$hidden->public_id}")->assertNotFound();
        $this->post("/n/{$site->public_id}/innstillinger/lenke")->assertForbidden();
        session()->flush();
        $invite()->assertSessionMissing('invitation_link');

        $this->delete("/n/{$site->public_id}/innstillinger/kunder/{$guest->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($guest);
    }

    public function test_the_owner_shares_a_link_and_turns_it_off(): void
    {
        $owner = User::factory()->create()->fresh();
        $site = Site::factory()->create(['account_id' => $owner->account_id]);
        $this->actingAs($owner)->post("/n/{$site->public_id}/innstillinger/lenke")->assertRedirect();
        $link = route('shared', $site->fresh()->share_token);
        $this->get("/n/{$site->public_id}/innstillinger")->assertSee($link);

        auth()->logout();
        $this->get($link)->assertOk()->assertSee($site->name)->assertDontSee('Innstillinger');
        $this->get($link.'/detaljer/side')->assertOk();
        $this->get("/n/{$site->public_id}")->assertRedirect('/logg-inn');

        $this->actingAs($owner)->delete("/n/{$site->public_id}/innstillinger/lenke");
        $this->get($link)->assertNotFound();
    }

    public function test_the_public_page_shows_only_what_the_owner_has_chosen(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::firstWhere('email', 'kari@example.com');
        $site = $owner->account->sites()->first();
        $url = '/statistikk/'.$site->public_id;
        $save = fn (array $data) => $this->actingAs($owner)->put("/n/{$site->public_id}/innstillinger/offentlig", $data);
        $this->get($url)->assertNotFound();

        $save(['is_public' => 1, 'parts' => ['sidevisninger', 'sider']])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get($url.'?tall=kundevink&periode=idag&filter[kundevink]=ringte')->assertOk()
            ->assertSee('/priser')->assertSee('Siste 4 uker')
            ->assertViewHas('metric', 'besokende')
            ->assertViewHas('chart', fn (array $chart) => array_column($chart['metrics'], 'id') === ['besokende', 'sidevisninger']
                && array_keys($chart['points'][0]['values']) === ['besokende', 'sidevisninger'] && ! isset($chart['points'][0]['kundevink']))
            ->assertViewHas('panels', fn (array $panels) => array_keys($panels[0]) === ['side'] && count($panels) === 1)
            ->assertDontSee('<th scope="col" class="num">Kundevink</th>', false)->assertDontSee('Innstillinger');
        $this->assertEmpty($this->get($url)->headers->getCookies());

        $save(['is_public' => 1, 'parts' => ['kundevink']]);
        $this->get($url)->assertOk()->assertSee('Ga et vink')->assertSee('Andelen av besøkene som ga minst ett kundevink')->assertDontSee('Sidevisninger');
        $save(['is_public' => 1, 'parts' => ['okter']])->assertSessionHasErrors('parts.0');
        $save(['parts' => ['kundevink']]);
        $this->get($url)->assertNotFound();
    }

    public function test_an_agency_cannot_take_over_someone_elses_user(): void
    {
        $agency = User::factory()->agency()->create();
        $site = Site::factory()->create(['account_id' => $agency->account_id]);
        $stranger = User::factory()->create();

        $this->actingAs($agency)->post("/n/{$site->public_id}/innstillinger/kunder", ['name' => 'x', 'email' => $stranger->email])->assertSessionHasErrors('email');
        $this->delete("/n/{$site->public_id}/innstillinger/kunder/{$stranger->id}")->assertNotFound();
        $this->delete("/konto/brukere/{$stranger->id}")->assertNotFound();
        $this->assertModelExists($stranger);
    }

    public function test_adding_and_deleting_a_site(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/nettsteder', ['name' => 'Eksempel', 'domain' => 'ikke en adresse'])->assertSessionHasErrors('domain');
        $this->post('/nettsteder', ['name' => 'Eksempel', 'domain' => 'https://www.Eksempel.no/om'])->assertSessionHasNoErrors();
        $site = Site::firstWhere('domain', 'eksempel.no');
        $this->assertSame([$user->email], $site->recipients()->pluck('email')->all());
        $this->get("/n/{$site->public_id}/innstillinger")->assertSee($site->public_id);

        DB::table('daily_stats')->insert(['site_id' => $site->id, 'dimension' => 'alt', 'day' => '2026-11-01']);
        $this->delete("/n/{$site->public_id}/innstillinger", ['confirm' => 'feil'])->assertSessionHasErrors('confirm');
        $this->delete("/n/{$site->public_id}/innstillinger", ['confirm' => 'eksempel.no'])->assertRedirect('/oversikt');
        $this->assertModelMissing($site);
        $this->assertDatabaseCount('daily_stats', 0);
    }

    public function test_an_agency_uploads_a_logo(): void
    {
        Storage::fake('public');
        $agency = User::factory()->agency()->create();

        $this->actingAs($agency)->patch('/konto', ['name' => 'Nytt navn', 'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')])->assertSessionHasErrors('logo');
        $this->patch('/konto', ['name' => 'Nytt navn', 'reply_to' => 'post@nordlys.example', 'logo' => UploadedFile::fake()->image('logo.png', 300, 80)])->assertSessionHasNoErrors();
        $account = $agency->account()->first();
        $this->assertSame('Nytt navn', $account->senderName());
        Storage::disk('public')->assertExists($account->logo_path);
    }
}
