<?php

namespace Tests\Feature;

use App\Models\SavedView;
use App\Models\Site;
use App\Models\User;
use App\Notifications\SetPassword;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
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
        $base = '/sites/'.$site->public_id;

        foreach (['', '/live', '/leads', '/funnels', '/funnels/new', '/funnels/'.$site->funnels()->min('id'), '/funnels/'.$site->funnels()->min('id').'?period=hour', '/funnels/'.$site->funnels()->min('id').'?period=12m', '/funnels/'.$site->funnels()->min('id').'?filter[channel]=search&period=12m', '/sessions', '/weekly-report', '/weekly-report/preview', '/settings', '/settings/tracking-code', '/settings/leads', '/settings/google', '/settings/sharing', '/settings/public', '/details/country', '/details/language', '/details/meta', '/search-terms', '/search-terms?row=akutt+r%C3%B8rlegger'] as $page) {
            $this->get($base.$page)->assertOk();
        }
        foreach (['period=today', 'period=yesterday', 'period=12m&compare=last-year', 'from=2026-06-01&to=2026-06-01', 'filter[referrer]=Google&filter[source]=', 'filter[page]=/priser&period=12m', 'filter[lead]=form&period=today', 'filter[meta]=sidetype%3Dtjeneste', 'filter[meta]=', 'filter=tull&period[]=x&from[]=1', 'compare=none'] as $query) {
            $this->get("$base?$query")->assertOk();
        }
        $this->get('/account')->assertOk();
        $this->get('/company')->assertOk();
        $this->get('/sites')->assertRedirect(route('dashboard', $site));

        $this->actingAs(User::firstWhere('email', 'agency@example.com'));
        $this->get('/sites?sort=change')->assertOk()->assertSee('Fjordvik Rør')->assertSee('Hent sporingskode');
        $this->get('/account')->assertOk();
        $this->get('/company')->assertOk();
        $this->get('/sites/new')->assertOk();
    }

    public function test_public_pages(): void
    {
        foreach (['/', '/privacy', '/login', '/forgot-password'] as $page) {
            $this->get($page)->assertOk();
        }
        config(['product.registration' => false]);
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->get('/sites')->assertRedirect('/login');
    }

    public function test_the_product_name_comes_from_the_config(): void
    {
        config(['app.name' => 'Prøvenavn']);

        foreach (['/', '/privacy', '/login'] as $page) {
            $this->get($page)->assertSee('Prøvenavn')->assertDontSee('Tvinkle');
        }
        $mail = (new SetPassword('kode'))->toMail(User::factory()->create()->fresh());
        $this->assertSame('Prøvenavn', $mail->from[1]);
        $this->assertStringContainsString('nytt passord til Prøvenavn', (string) $mail->render());
    }

    public function test_the_demo_page_runs_the_script_with_the_chosen_site(): void
    {
        $this->get('/demo')->assertOk()->assertDontSee('data-site=', false);
        $this->get('/demo?site=abc123def456')->assertOk()->assertSee('data-site="abc123def456"', false);
        $this->get('/demo?'.http_build_query(['site' => '<script defer src="https://x.example/k.js" data-nettsted="abc123def456"></script>']))
            ->assertRedirect('/demo?site=abc123def456');
        $this->get('/demo?'.http_build_query(['site' => '"><script>alert(1)</script>']))->assertOk()
            ->assertSee('Fant ingen ID')->assertDontSee('alert(1)', false);
        $this->get('/demo/thanks?site=abc123def456')->assertOk()->assertSee('data-site-event-view', false);
        $this->assertEmpty($this->get('/demo')->headers->getCookies());
        $this->get('/demo')->assertHeader('X-Robots-Tag', 'noindex');
        $this->get('/help/events/meta')->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_shared_links_to_open_pages_show_the_picture_of_the_front_page(): void
    {
        foreach (['/', '/privacy', '/terms', '/data-processing-agreement'] as $page) {
            $this->get($page)->assertSee('/images/share-home.png"', false)->assertDontSee('/images/share.png', false);
        }
        $this->assertSame([1200, 630], array_slice(getimagesize(public_path('images/share-home.png')), 0, 2));
    }

    public function test_open_pages_show_a_way_in_to_people_who_are_signed_in(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['password' => 'et-langt-passord', 'theme' => 'dark']);
        $pages = ['/' => 'Åpne '.config('app.name'), '/help' => 'Til dashbordet', '/privacy' => 'Til dashbordet', '/terms' => 'Til dashbordet'];
        $cookies = collect($this->post('/login', ['email' => $user->email, 'password' => 'et-langt-passord', 'remember' => 1])->assertRedirect('/sites')->headers->getCookies())
            ->mapWithKeys(fn ($cookie) => [$cookie->getName() => $cookie->getValue()]);
        $session = $cookies->only(config('session.cookie'));
        $remembered = $cookies->only(Auth::guard()->getRecallerName());
        $this->assertCount(1, $remembered);
        $visit = function (string $page, $cookies) {
            // As in a new request: nothing is left from the one before.
            Auth::forgetGuards();
            $this->app['cookie']->flushQueuedCookies();
            $this->app['session']->forgetDrivers();
            $this->app->forgetInstance('session.store');

            return $this->call('GET', $page, cookies: $cookies->all());
        };

        foreach ([$session, $remembered] as $known) {
            foreach ($pages as $page => $text) {
                $response = $visit($page, $known)->assertOk()->assertSee($text)->assertDontSee('Logg inn</a>', false)->assertSee('data-theme="light"', false);
                $this->assertSame([], $response->headers->getCookies());
                $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            }
        }
        foreach ([collect(), collect([config('session.cookie') => 'utløpt'])] as $unknown) {
            foreach ($pages as $page => $text) {
                $this->assertSame([], $visit($page, $unknown)->assertOk()->assertSee('Logg inn</a>', false)->assertDontSee($text)->headers->getCookies());
            }
        }
        $visit('/login', $session)->assertRedirect('/sites');
    }

    public function test_open_pages_set_no_cookies(): void
    {
        foreach (['/', '/privacy'] as $page) {
            $this->assertSame([], $this->get($page)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->headers->getCookies());
        }
        $this->actingAs(User::factory()->create()->fresh())->get('/login')->assertRedirect('/sites');
    }

    public function test_prices_come_from_one_place(): void
    {
        config(['product.prices' => ['site' => 1234, 'extra_site' => 56, 'white_label' => 789, 'free_visitors' => 400]]);
        $space = mb_substr(num(1000), 1, 1);

        $this->get('/')->assertSee('id="pricing"', false)->assertSee("1{$space}234 kr")->assertSee('56 kr')->assertSee('789 kr')->assertSee('400 besøkende')
            ->assertSee("Ti nettsteder blir 1{$space}738 kr");
        $this->get('/help/getting-started/pricing')->assertOk()->assertSee("<strong>1{$space}346 kr</strong>", false)->assertSee("<strong>2{$space}527 kr</strong>", false)
            ->assertDontSee('%price')->assertDontSee('%free');
        $this->actingAs(User::factory()->create()->fresh())->get('/company')->assertSee('789 kr');
    }

    public function test_the_terms_are_hidden_until_the_company_is_known(): void
    {
        config(['product.provider' => ['name' => null, 'number' => null], 'product.registration' => true]);
        $this->get('/terms')->assertNotFound();
        $this->get('/data-processing-agreement')->assertNotFound();
        $this->get('/privacy')->assertOk()->assertDontSee('data-processing-agreement');
        $this->get('/sitemap.xml')->assertDontSee('/terms');
        $this->get(route('register'))->assertOk()->assertDontSee('vilkårene');

        config(['product.provider' => ['name' => 'Eksempel AS', 'number' => '999 999 999'], 'product.contact_email' => 'post@eksempel.example']);
        $terms = $this->get('/terms')->assertOk()->assertSee('Eksempel AS')->assertHeaderMissing('X-Robots-Tag');
        $this->assertEmpty($terms->headers->getCookies());
        $agreement = $this->get('/data-processing-agreement')->assertOk()->assertSee('Eksempel AS')->assertHeaderMissing('X-Robots-Tag');
        $this->assertEmpty($agreement->headers->getCookies());
        $this->get('/sitemap.xml')->assertSee('/terms')->assertSee('/data-processing-agreement');
        $this->get(route('register'))->assertSee(route('terms'));
        // One address and one company, everywhere.
        foreach (['/', '/privacy', '/terms', '/help/privacy/roles'] as $page) {
            $this->get($page)->assertSee('mailto:post@eksempel.example', false)->assertSee('999 999 999')->assertDontSee('webmaker');
        }
    }

    public function test_login_is_limited_per_email_address(): void
    {
        $login = fn (string $email) => $this->post('/login', ['email' => $email, 'password' => 'feil']);
        foreach (range(1, 5) as $attempt) {
            $login('kari@example.com')->assertSessionHasErrors('email');
        }
        $login('Kari@example.com')->assertTooManyRequests();
        $login('ola@example.com')->assertSessionHasErrors('email');
    }

    public function test_the_site_menu_lists_only_sites_the_user_may_see(): void
    {
        $user = User::factory()->whiteLabel()->create()->fresh();
        [$site, $other] = Site::factory()->count(2)->create(['account_id' => $user->account_id]);
        $hidden = Site::factory()->create();

        $this->actingAs($user)->get('/sites/'.$site->public_id)->assertOk()
            ->assertSee(route('dashboard', $other))->assertDontSee(route('dashboard', $hidden));
    }

    public function test_a_business_can_add_and_switch_between_several_sites(): void
    {
        $user = User::factory()->create()->fresh();
        $first = Site::factory()->create(['account_id' => $user->account_id]);
        $this->actingAs($user)->get('/sites/'.$first->public_id)->assertSee(route('sites.create'))->assertDontSee('Alle nettsteder');

        $this->post('/sites', ['name' => 'Nummer to', 'domain' => 'nummer-to.example', 'timezone' => 'Europe/London'])->assertSessionHasNoErrors();
        $second = Site::firstWhere('domain', 'nummer-to.example');
        $this->get("/sites/{$second->public_id}")->assertSee('Storbritannia');
        $this->post('/sites', ['name' => 'x', 'domain' => 'x.example', 'timezone' => 'Mars/Olympus'])->assertSessionHasErrors('timezone');

        $this->get('/sites/'.$first->public_id)->assertSee(route('dashboard', $second))->assertSee('Alle nettsteder');
        $this->get('/sites')->assertOk()->assertSee($first->domain)->assertSee($second->domain)
            ->assertSee('Ingen besøk ennå')->assertDontSee('<svg class="sparkline"', false);
    }

    public function test_an_invited_client_is_not_offered_to_add_sites(): void
    {
        $client = User::factory()->create(['account_id' => null])->fresh();
        $sites = Site::factory()->count(2)->create();
        $client->invitedSites()->attach($sites);

        $this->actingAs($client)->get('/sites/'.$sites[0]->public_id)
            ->assertSee(route('dashboard', $sites[1]))->assertDontSee(route('sites.create'));
    }

    public function test_nobody_reaches_another_accounts_site(): void
    {
        $site = Site::factory()->create();
        $this->actingAs(User::factory()->whiteLabel()->create());

        foreach (['', '/leads', '/sessions', '/weekly-report', '/settings', '/settings/tracking-code', '/settings/leads', '/settings/google', '/settings/sharing', '/settings/public'] as $page) {
            $this->get('/sites/'.$site->public_id.$page)->assertNotFound();
        }
        $this->delete('/sites/'.$site->public_id.'/settings', ['confirm' => $site->domain])->assertNotFound();
        $this->assertModelExists($site);
    }

    public function test_an_agency_invites_a_client_who_can_look_but_not_change(): void
    {
        Notification::fake();
        $agency = User::factory()->whiteLabel('Nordlys Web')->create()->fresh();
        $site = Site::factory()->create(['account_id' => $agency->account_id]);
        $hidden = Site::factory()->create(['account_id' => $agency->account_id, 'domain' => 'annen.example']);

        $this->actingAs($agency)->post("/sites/{$site->public_id}/settings/clients", ['name' => 'Kari', 'email' => 'Kari@Fjordvik.example', 'report' => 1])->assertSessionHasNoErrors();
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
        preg_match('#reset-password/([^?]+)#', $link, $token);
        $this->post('/reset-password', ['token' => $token[1], 'email' => $client->email, 'password' => 'et-langt-passord', 'invitation' => 1])->assertRedirect('/sites');
        $this->assertAuthenticatedAs($client);

        $this->get("/sites/{$site->public_id}")->assertOk()->assertSee('Nordlys Web')->assertDontSee('Innstillinger');
        $this->get("/sites/{$site->public_id}/weekly-report")->assertOk()->assertDontSee('Mottakere');
        $this->get("/sites/{$site->public_id}/settings")->assertForbidden();
        $this->get("/sites/{$site->public_id}/settings/sharing")->assertForbidden();
        $this->patch("/sites/{$site->public_id}/settings", ['name' => 'x', 'domain' => 'x.no'])->assertForbidden();
        $this->post('/sites', ['name' => 'x', 'domain' => 'x.no'])->assertForbidden();
        $this->patch('/company', ['name' => 'x'])->assertForbidden();
        $this->get('/company')->assertForbidden();
        $this->get('/account')->assertOk()->assertDontSee('/company');
        $this->get("/sites/{$hidden->public_id}")->assertNotFound();
    }

    public function test_a_business_invites_someone_who_can_only_look(): void
    {
        Notification::fake();
        $owner = User::factory()->create()->fresh();
        [$site, $hidden] = Site::factory()->count(2)->create(['account_id' => $owner->account_id]);
        $invite = fn () => $this->actingAs($owner)->post("/sites/{$site->public_id}/settings/clients", ['name' => 'Per', 'email' => 'per@example.com']);

        $first = $invite()->assertSessionHasNoErrors()->getSession()->get('invitation_link');
        $guest = User::firstWhere('email', 'per@example.com');
        Notification::assertSentTo($guest, SetPassword::class, fn ($notification) => $notification->toMail($guest)->from[1] === config('app.name'));
        $this->assertDatabaseMissing('report_recipients', ['email' => 'per@example.com']);

        // Inviting again gives a new link, until the person has chosen a password.
        $link = $invite()->assertSessionHasNoErrors()->getSession()->get('invitation_link');
        $this->assertNotSame($first, $link);
        auth()->logout();
        preg_match('#reset-password/([^?]+)#', $link, $token);
        $this->post('/reset-password', ['token' => $token[1], 'email' => $guest->email, 'password' => 'et-langt-passord', 'invitation' => 1])->assertRedirect('/sites');
        $this->get("/sites/{$site->public_id}")->assertOk();
        $this->get("/sites/{$hidden->public_id}")->assertNotFound();
        $this->post("/sites/{$site->public_id}/settings/link")->assertForbidden();
        session()->flush();
        $invite()->assertSessionMissing('invitation_link');

        $this->delete("/sites/{$site->public_id}/settings/clients/{$guest->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($guest);
    }

    public function test_the_owner_shares_a_link_and_turns_it_off(): void
    {
        $owner = User::factory()->create()->fresh();
        $site = Site::factory()->create(['account_id' => $owner->account_id]);
        $this->actingAs($owner)->post("/sites/{$site->public_id}/settings/link")->assertRedirect();
        $link = route('shared', $site->fresh()->share_token);
        $this->get("/sites/{$site->public_id}/settings/sharing")->assertSee($link);

        auth()->logout();
        $this->get($link)->assertOk()->assertSee($site->name)->assertDontSee('Innstillinger');
        $this->get($link.'/details/page')->assertOk();
        $this->get("/sites/{$site->public_id}")->assertRedirect('/login');

        $this->actingAs($owner)->delete("/sites/{$site->public_id}/settings/link");
        $this->get($link)->assertNotFound();
    }

    public function test_the_public_page_shows_only_what_the_owner_has_chosen(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::firstWhere('email', 'kari@example.com');
        $site = $owner->account->sites()->first();
        $url = '/stats/'.$site->public_id;
        $save = fn (array $data) => $this->actingAs($owner)->put("/sites/{$site->public_id}/settings/public", $data);
        $this->get($url)->assertNotFound();

        $save(['is_public' => 1, 'parts' => ['pageviews', 'pages']])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get($url.'?metric=leads&period=today&filter[lead]=ringte')->assertOk()
            ->assertSee('/priser')->assertSee('Siste 4 uker')
            ->assertViewHas('metric', 'visitors')
            ->assertViewHas('chart', fn (array $chart) => array_column($chart['metrics'], 'id') === ['visitors', 'pageviews']
                && array_keys($chart['points'][0]['values']) === ['visitors', 'pageviews'] && ! isset($chart['points'][0]['leads']))
            ->assertViewHas('panels', fn (array $panels) => array_keys($panels[0]) === ['page'] && count($panels) === 1)
            ->assertDontSee('<th scope="col" class="num">Kundevink</th>', false)->assertDontSee('Innstillinger');
        $this->assertEmpty($this->get($url)->headers->getCookies());

        $save(['is_public' => 1, 'parts' => ['leads']]);
        $this->get($url)->assertOk()->assertSee('Ga et vink')->assertSee('Andelen av besøkene som ga minst ett kundevink')->assertDontSee('Sidevisninger');
        $save(['is_public' => 1, 'parts' => ['sessions']])->assertSessionHasErrors('parts.0');
        $save(['parts' => ['leads']]);
        $this->get($url)->assertNotFound();
    }

    public function test_an_agency_cannot_take_over_someone_elses_user(): void
    {
        $agency = User::factory()->whiteLabel()->create();
        $site = Site::factory()->create(['account_id' => $agency->account_id]);
        $stranger = User::factory()->create();

        $this->actingAs($agency)->post("/sites/{$site->public_id}/settings/clients", ['name' => 'x', 'email' => $stranger->email])->assertSessionHasErrors('email');
        $this->delete("/sites/{$site->public_id}/settings/clients/{$stranger->id}")->assertNotFound();
        $this->delete("/company/users/{$stranger->id}")->assertNotFound();
        $this->assertModelExists($stranger);
    }

    public function test_adding_and_deleting_a_site(): void
    {
        $user = User::factory()->create()->refresh();
        $this->actingAs($user)->post('/sites', ['name' => 'Eksempel', 'domain' => 'ikke en adresse'])->assertSessionHasErrors('domain');
        $this->post('/sites', ['name' => 'Eksempel', 'domain' => 'https://www.Eksempel.no/om', 'report' => 1])->assertSessionHasNoErrors();
        $site = Site::firstWhere('domain', 'eksempel.no');
        $this->assertSame([$user->email], $site->recipients()->pluck('email')->all());
        $this->get("/sites/{$site->public_id}/settings/tracking-code")->assertSee($site->snippet());

        DB::table('daily_stats')->insert(['site_id' => $site->id, 'dimension' => 'total', 'day' => '2026-11-01']);
        foreach ([$site->id, $site->id + 1] as $id) {
            DB::table('incoming_hits')->insert(['day' => '2026-11-01', 'payload' => json_encode(['site_id' => $id])]);
        }
        $this->delete("/sites/{$site->public_id}/settings", ['confirm' => 'feil'])->assertSessionHasErrors('confirm');
        $this->delete("/sites/{$site->public_id}/settings", ['confirm' => 'eksempel.no'])->assertRedirect('/sites');
        $this->assertModelMissing($site);
        $this->assertDatabaseCount('daily_stats', 0);
        $this->assertSame([$site->id + 1], DB::table('incoming_hits')->pluck('payload')->map(fn (string $hit) => json_decode($hit, true)['site_id'])->all());
    }

    public function test_whoever_adds_a_site_chooses_whether_to_get_the_monday_email(): void
    {
        $user = User::factory()->create()->fresh();
        $ticked = fn () => (bool) preg_match('/name="report"[^>]*checked/', $this->get('/sites/new')->assertOk()->assertSee($user->email)->getContent());
        $this->actingAs($user);
        $this->assertTrue($ticked());

        $this->post('/sites', ['name' => 'Fjordvik Rør', 'domain' => 'fjordvik.example'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('report_recipients', 0);
        // The form remembers the last choice.
        $this->assertFalse($ticked());

        $this->post('/sites', ['name' => 'Lia', 'domain' => 'lia.example', 'report' => 1])->assertSessionHasNoErrors();
        $this->assertSame([$user->email], Site::firstWhere('domain', 'lia.example')->recipients()->pluck('email')->all());
        $this->assertTrue($ticked());
    }

    public function test_the_page_about_you_changes_your_name_and_not_the_company(): void
    {
        $user = User::factory()->create()->fresh();
        $company = $user->account->name;

        $this->actingAs($user)->get('/account')->assertOk()->assertSee(route('company'))->assertDontSee('Inviter kollega');
        $this->patch('/account/name', ['name' => 'Nytt Navn', 'email' => 'ny@example.com'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Nytt Navn', 'email' => $user->email]);
        $this->assertDatabaseHas('accounts', ['id' => $user->account_id, 'name' => $company]);
    }

    public function test_an_account_without_white_label_can_ask_for_it_but_not_set_a_logo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create()->fresh();

        $this->actingAs($user)->get('/company')->assertSee('Spør om whitelabel')->assertDontSee('name="logo"', false)->assertDontSee('name="reply_to"', false);
        $this->patch('/company', ['name' => 'Nytt navn', 'reply_to' => 'post@fjordvik.example', 'logo' => UploadedFile::fake()->image('logo.png', 300, 80)])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('accounts', ['id' => $user->account_id, 'name' => 'Nytt navn', 'reply_to' => null, 'logo_path' => null]);

        $this->actingAs(User::factory()->whiteLabel()->create()->fresh())->get('/company')->assertDontSee('Spør om whitelabel')->assertSee('name="logo"', false)->assertSee('name="reply_to"', false);
    }

    public function test_a_colleague_is_invited_in_our_name_unless_the_account_has_white_label(): void
    {
        Notification::fake();
        $owners = [config('app.name') => User::factory()->create()->fresh(), 'Nordlys Web' => User::factory()->whiteLabel('Nordlys Web')->create()->fresh()];
        foreach (array_keys($owners) as $i => $sender) {
            $this->actingAs($owners[$sender])->post('/company/users', ['invite_name' => 'Per', 'email' => "per{$i}@example.com"])->assertSessionHasNoErrors();
            $colleague = User::firstWhere('email', "per{$i}@example.com");
            Notification::assertSentTo($colleague, SetPassword::class, function ($notification) use ($colleague, $sender, $owners) {
                $mail = $notification->toMail($colleague);

                return $mail->from[1] === $sender && str_starts_with($mail->introLines[0], $owners[$sender]->account->name.' har gitt deg tilgang');
            });
        }
    }

    public function test_an_account_with_white_label_uploads_a_logo(): void
    {
        Storage::fake('public');
        $agency = User::factory()->whiteLabel()->create();

        $this->actingAs($agency)->patch('/company', ['name' => 'Nytt navn', 'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')])->assertSessionHasErrors('logo');
        $this->patch('/company', ['name' => 'Nytt navn', 'reply_to' => 'post@nordlys.example', 'logo' => UploadedFile::fake()->image('logo.png', 300, 80)])->assertSessionHasNoErrors();
        $account = $agency->account()->first();
        $this->assertSame('Nytt navn', $account->senderName());
        Storage::disk('public')->assertExists($account->logo_path);
    }

    public function test_norwegian_addresses_from_before_still_lead_to_the_right_page(): void
    {
        foreach ([
            '/personvern' => '/privacy',
            '/logg-inn' => '/login',
            '/nettsteder/nytt' => '/sites/new',
            '/statistikk/abc?periode=4u&tall=besokende' => '/stats/abc?period=4w&metric=visitors',
            '/nytt-passord/delt?email=kari%40example.com&invitasjon=1' => '/reset-password/delt?email=kari%40example.com&invitation=1',
            // A secret that looks like one of the words is left alone.
            '/delt/kart/detaljer/side?rad=%2Fpriser' => '/shared/kart/details/page?row=%2Fpriser',
            '/avmeld/hemmelig' => '/unsubscribe/hemmelig',
            '/n/abc/okter/2026-12-31/12' => '/sites/abc/sessions/2026-12-31/12',
            '/n/abc/kundevink?filter[kundevink]=telefon&filter[by]=&mot=ifjor' => '/sites/abc/leads?filter%5Blead%5D=phone&filter%5Bcity%5D=&compare=last-year',
            '/n/abc?filter[meta]=plassering%3Dfooter' => '/sites/abc?filter%5Bmeta%5D=placement%3Dfooter',
            '/n/abc?filter[kanal]=S%C3%B8k&filter[enhet]=PC' => '/sites/abc?filter%5Bchannel%5D=search&filter%5Bdevice%5D=desktop',
            '/n/abc/mandagsmail/visning' => '/sites/abc/weekly-report/preview',
            '/bilder/dashbord.png' => '/images/dashboard.png',
        ] as $old => $new) {
            $this->get($old)->assertStatus(301)->assertRedirect($new);
        }
    }

    public function test_the_filter_bar(): void
    {
        $this->seed();
        $user = User::firstWhere('email', 'kari@example.com');
        $site = $user->account->sites()->first();
        $page = "/sites/{$site->public_id}";
        $this->actingAs($user);

        $this->get($page)->assertOk()->assertSee('data-open-filter', false)->assertDontSee('Lagre som visning');
        $filters = ['page' => ['contains' => '/pris'], 'device' => ['not' => 'mobile'], 'lead' => 'phone'];
        $this->get($page.'?'.http_build_query(['filter' => $filters, 'period' => '7d']))->assertOk()->assertViewHas('filters', $filters)
            ->assertSee('Lagre som visning')
            ->assertSee('value="Side inneholder /pris, Enhet er ikke Mobil, Kundevink er Trykket på', false)
            // The form for own dates keeps them all.
            ->assertSee('name="filter[page][contains]" value="/pris"', false)
            // One is removed, or asks for something else, and the others stay.
            ->assertSee(e($page.'?'.http_build_query(['filter' => array_slice($filters, 1), 'period' => '7d'])), false)
            ->assertSee(e($page.'?'.http_build_query(['filter' => ['page' => ['excludes' => '/pris']] + $filters, 'period' => '7d'])), false);

        // What we do not understand is left out.
        $this->get($page.'?filter[page][like]=/&filter[device][contains]=m&filter[city][contains]=&filter[lead][not][]=x&filter[entry][not]=')
            ->assertOk()->assertViewHas('filters', ['entry' => ['not' => '']]);

        foreach (['leads', 'sessions', 'goals', 'funnels', 'goals?goal=form', 'details/page'] as $path) {
            $this->get("{$page}/{$path}".(str_contains($path, '?') ? '&' : '?').'filter[page][excludes]=/pris&filter[lead][contains]=tele&filter[meta][not]=placement%3Dfooter')
                ->assertOk()->assertSee('inneholder ikke')->assertDontSee('Lagre som visning');
        }

        $this->post("{$page}/views", ['name' => 'Uten priser', 'query' => 'filter[page][not]=/priser&period=7d'])->assertSessionHas('status');
        $this->assertSame(['filter' => ['page' => ['not' => '/priser']], 'period' => '7d'], $site->savedViews()->firstWhere('name', 'Uten priser')->query);
        $this->get($page)->assertSee('filter%5Bpage%5D%5Bnot%5D=%2Fpriser', false);
    }

    public function test_saved_views_are_described_renamed_and_deleted_with_undo(): void
    {
        $user = User::factory()->create()->fresh();
        $site = Site::factory()->create(['account_id' => $user->account_id, 'first_hit_at' => now()]);
        $page = route('dashboard', $site);
        $this->actingAs($user)->get($page)->assertSee('Ingen lagrede visninger ennå');

        $query = ['filter' => ['page' => ['not' => '/priser'], 'city' => ''], 'period' => '7d'];
        $ads = $site->savedViews()->create(['name' => 'Annonser', 'query' => $query]);
        // Only a period, from when the menu could save that.
        $site->savedViews()->create(['name' => 'I fjor', 'query' => ['period' => '12m', 'compare' => 'last-year']]);
        $site->savedViews()->create(['name' => 'Side er /a, Kanal er Søk', 'query' => ['filter' => ['page' => '/a', 'channel' => 'search']]]);
        $this->get($page)->assertSee('Siste 7 dager, By er Ukjent, Side er ikke /priser')->assertSee('Siste 12 måneder, mot samme tid i fjor')
            ->assertDontSee('Siste 4 uker, Kanal er Søk, Side er /a')->assertViewHas('shownView', null);
        $this->get(route('dashboard', ['site' => $site] + $ads->address()))->assertViewHas('shownView', fn (?SavedView $view) => $view?->name === 'Annonser')->assertSee('Lagret som «Annonser»');

        $this->patch(route('views.update', [$site, $ads]), ['name' => ''])->assertSessionHasErrors('name');
        $this->patch(route('views.update', [$site, $ads]), ['name' => 'Uten priser'])->assertSessionHas('status', 'Visningen heter nå «Uten priser».');

        $undo = $this->delete(route('views.destroy', [$site, $ads]))->assertSessionHas('status', '«Uten priser» er slettet.')->getSession()->get('undo');
        $this->assertModelMissing($ads);
        $this->get($page)->assertSee('Angre');
        $this->post($undo['url'], $undo['fields']);
        $this->assertEquals($query, $site->savedViews()->firstWhere('name', 'Uten priser')->query);

        $other = Site::factory()->create(['account_id' => $user->account_id]);
        $this->patch(route('views.update', [$other, $site->savedViews()->first()]), ['name' => 'X'])->assertNotFound();
    }

    public function test_the_filter_bar_suggests_what_the_site_has_had(): void
    {
        $user = User::factory()->create()->fresh();
        $site = Site::factory()->create(['account_id' => $user->account_id, 'first_hit_at' => now()]);
        $site->forceFill(['share_token' => str_repeat('a', 40)])->save();
        DB::table('visits')->insert(['site_id' => $site->id, 'day' => $site->today()->toDateString(), 'hour' => 1, 'visitor' => 'a', 'started_at' => now(), 'last_seen_at' => now(), 'device' => 'mobile']);

        $this->get("/sites/{$site->public_id}/filter-values")->assertRedirect('/login');
        $shared = $this->getJson('/shared/'.str_repeat('a', 40).'/filter-values?period=7d')->assertOk();
        $own = $this->actingAs($user)->getJson("/sites/{$site->public_id}/filter-values?period=7d")->assertOk()
            ->assertJsonPath('device', [['value' => 'mobile', 'text' => 'Mobil', 'count' => 1]]);
        $this->assertSame($own->json(), $shared->json());
        $this->get('/shared/'.str_repeat('a', 40).'?filter[page][not]=/')->assertOk()->assertSee('er ikke')->assertDontSee('Lagre som visning');
        $this->actingAs(User::factory()->create())->getJson("/sites/{$site->public_id}/filter-values")->assertNotFound();
    }

    public function test_old_words_in_the_query_are_sent_on_once_and_saved_views_keep_working(): void
    {
        $user = User::factory()->create()->fresh();
        $site = Site::factory()->create(['account_id' => $user->account_id]);
        $site->savedViews()->create(['name' => 'Fra Google', 'query' => ['periode' => 'igar', 'filter' => ['referrer' => 'Google'], 'steg' => 'uke']]);
        $page = route('dashboard', $site);

        $this->actingAs($user)->get($page.'?periode=alt&filter[side]=/priser')->assertStatus(301)
            ->assertRedirect($new = $page.'?period=all&filter%5Bpage%5D=%2Fpriser');
        $this->get($new)->assertOk()->assertViewHas('filters', ['page' => '/priser'])
            ->assertSee('?step=week&amp;filter%5Breferrer%5D=Google&amp;period=yesterday', false);
        $this->get($page.'?filter[channel]='.rawurlencode('Sosiale medier'))->assertRedirect($page.'?filter%5Bchannel%5D=social');
        $this->get($page.'?filter[lead]=phone')->assertViewHas('filters', ['lead' => 'phone']);
    }
}
