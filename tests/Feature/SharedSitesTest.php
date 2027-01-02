<?php

namespace Tests\Feature;

use App\Models\InvoicePlan;
use App\Models\Site;
use App\Models\SiteInvitation;
use App\Models\User;
use App\Notifications\InvitedToSite;
use App\Support\Invitations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SharedSitesTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'et-langt-passord';

    private User $agency;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->agency = User::factory()->whiteLabel('Nordlys Web')->create()->fresh();
        $this->site = Site::factory()->create(['account_id' => $this->agency->account_id, 'name' => 'Fjordvik Rør', 'domain' => 'fjordvik.example']);
    }

    public function test_someone_new_gets_nothing_before_they_accept_and_can_only_look_afterwards(): void
    {
        $hidden = Site::factory()->create(['account_id' => $this->agency->account_id, 'domain' => 'annen.example']);
        $link = $this->invite('Kari@Ny.example', ['report' => 1]);
        $this->assertDatabaseMissing('users', ['email' => 'kari@ny.example']);
        $this->assertDatabaseCount('report_recipients', 0);
        $this->get(route('settings.sharing', $this->site))->assertSee('Venter på svar')->assertDontSee($link);

        $this->signOut();
        $this->get($link)->assertOk()->assertSee('Nordlys Web')->assertDontSee(config('app.name'));
        $this->post($link, ['name' => 'Kari', 'password' => 'kort'])->assertSessionHasErrors('password');
        $this->post($link, ['name' => 'Kari', 'password' => self::PASSWORD, 'email' => 'en-annen@ny.example'])->assertRedirect(route('dashboard', $this->site));
        $kari = User::firstWhere('email', 'kari@ny.example');
        $this->assertAuthenticatedAs($kari);
        $this->assertNull($kari->account_id);
        $this->assertDatabaseHas('report_recipients', ['email' => 'kari@ny.example', 'site_id' => $this->site->id]);

        $this->get(route('dashboard', $this->site))->assertOk()->assertSee('Nordlys Web')->assertDontSee('Innstillinger');
        $this->assertCanOnlyLook();
        $this->get('/company')->assertForbidden();
        $this->post('/sites', ['name' => 'x', 'domain' => 'x.no'])->assertForbidden();
        $this->get(route('dashboard', $hidden))->assertNotFound();

        // The link works once.
        $this->get($link)->assertNotFound()->assertSee('Invitasjonen gjelder ikke lenger');
    }

    public function test_the_email_carries_the_name_of_the_agency_only_with_white_label(): void
    {
        $this->invite('kari@ny.example');
        $html = (string) Notification::sent(new AnonymousNotifiable, InvitedToSite::class)->last()->toMail()->render();
        $this->assertStringContainsString('Nordlys Web', $html);
        $this->assertStringNotContainsString(config('app.name'), $html);

        $this->agency->account->update(['white_label' => false]);
        $this->invite('kari@ny.example');
        $mail = Notification::sent(new AnonymousNotifiable, InvitedToSite::class)->last()->toMail();
        $this->assertSame(config('app.name'), $mail->from[1]);
        $this->assertStringContainsString('Nordlys Web vil dele', (string) $mail->render());
    }

    public function test_someone_with_their_own_account_sees_the_shared_site_among_their_own(): void
    {
        $owner = $this->owner();
        $own = Site::factory()->create(['account_id' => $owner->account_id, 'name' => 'Min egen']);
        $link = $this->invite($owner->email);

        $this->actingAs($owner)->get(route('dashboard', $this->site))->assertNotFound();
        $this->get('/sites')->assertOk()->assertSee('Du har fått en invitasjon')->assertDontSee('Delt med deg');
        $this->signOut();
        $this->get($link)->assertRedirect('/login');
        $this->post('/login', ['email' => $owner->email, 'password' => 'password-for-testing'])->assertRedirect($link);
        $this->post($link)->assertRedirect(route('dashboard', $this->site));

        $this->get('/sites')->assertOk()->assertSee('Min egen')->assertSee('Fjordvik Rør')->assertSee('Delt med deg')->assertDontSee('Du har fått en invitasjon');
        $this->get(route('dashboard', $this->site))->assertOk()->assertSee('Delt med deg')->assertSee(route('sites.create'));
        $this->assertCanOnlyLook();
        $this->get(route('settings', $own))->assertOk();
        // What is invoiced is counted from these.
        $this->assertSame([$own->id], $owner->account->sites()->pluck('id')->all());
    }

    public function test_an_invitation_is_answered_in_the_list_only_by_someone_whose_address_is_confirmed(): void
    {
        $owner = $this->owner();
        $this->invite($owner->email);
        $invitation = SiteInvitation::sole();

        // The password of this user may have been chosen by whoever created it.
        $this->actingAs($owner)->get('/sites')->assertOk()->assertSee('Åpne lenken i e-posten')->assertDontSee('Nordlys Web')->assertDontSee('fjordvik.example');
        $this->post("/invitations/{$invitation->id}/accept")->assertNotFound();
        $this->post("/invitations/{$invitation->id}/decline")->assertNotFound();

        $owner->confirmEmail();
        $this->actingAs($owner->fresh())->get('/sites')->assertSee('Nordlys Web')->assertSee('fjordvik.example');
        $this->post("/invitations/{$invitation->id}/accept")->assertRedirect(route('dashboard', $this->site));
        $this->get(route('dashboard', $this->site))->assertOk();
    }

    public function test_nobody_else_can_answer_an_invitation(): void
    {
        $link = $this->invite('kari@ny.example');
        $invitation = SiteInvitation::sole();
        $stranger = $this->owner();
        $stranger->confirmEmail();

        $this->actingAs($stranger)->get('/sites')->assertDontSee('fjordvik.example');
        foreach (['accept', 'decline'] as $answer) {
            $this->post("/invitations/{$invitation->id}/{$answer}")->assertNotFound();
        }
        $this->post("/sites/{$this->site->public_id}/settings/invitations/{$invitation->id}")->assertNotFound();
        $this->delete("/sites/{$this->site->public_id}/settings/invitations/{$invitation->id}")->assertNotFound();
        $own = Site::factory()->create(['account_id' => $stranger->account_id]);
        $this->delete("/sites/{$own->public_id}/settings/invitations/{$invitation->id}")->assertNotFound();
        $this->get($link)->assertOk()->assertSee('Invitasjonen er til kari@ny.example');
        $this->post($link)->assertForbidden();
        $this->get('/invitation/'.$invitation->token)->assertNotFound();
        $this->assertModelExists($invitation);
        $this->assertDatabaseCount('site_user', 0);

        // An address that only looks the same to the database.
        $twin = User::factory()->create(['email' => 'kári@ny.example'])->fresh();
        $twin->confirmEmail();
        $this->assertSame(0, $twin->siteInvitations()->count());
    }

    public function test_the_one_who_invites_cannot_tell_whether_the_address_has_a_user(): void
    {
        $owner = $this->owner();
        $answer = function (string $email): array {
            $response = $this->actingAs($this->agency)->from('/x')->post($this->clients(), ['name' => 'Per', 'email' => $email])->assertSessionHasNoErrors()->assertSessionMissing('invitation_link');
            $page = $this->get(route('settings.sharing', $this->site))->assertSee('Venter på svar')->getContent();
            SiteInvitation::query()->delete();
            $clean = fn (string $text) => preg_replace(['~settings/invitations/\d+~', '~<input type="hidden" name="_token"[^>]*>~'], '', str_replace($email, 'ADDRESS', $text));

            return [$response->status(), $clean(session('status') ?? ''), $clean($page)];
        };

        $this->assertSame($answer('ingen@ny.example'), $answer($owner->email));
    }

    public function test_an_old_link_for_the_first_password_stops_working_once_the_address_is_confirmed(): void
    {
        // Another company made the user, and still has the link.
        $colleague = $this->owner();
        $token = Password::broker('invitations')->createToken($colleague);
        $link = $this->invite($colleague->email);

        $this->actingAs($colleague)->post($link)->assertRedirect();
        $this->signOut();
        $this->post('/reset-password', ['token' => $token, 'email' => $colleague->email, 'password' => self::PASSWORD, 'invitation' => 1])->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_the_forgotten_password_link_confirms_the_address_but_the_first_password_does_not(): void
    {
        foreach (['invitations' => 1, 'users' => 0] as $broker => $invitation) {
            $user = $this->owner();
            $this->post('/reset-password', ['token' => Password::broker($broker)->createToken($user), 'email' => $user->email, 'password' => self::PASSWORD, 'invitation' => $invitation])->assertRedirect('/sites');
            $this->assertSame(! $invitation, $user->fresh()->email_confirmed_at !== null);
            $this->signOut();
        }
    }

    public function test_an_invitation_is_withdrawn_declined_and_sent_again(): void
    {
        $first = $this->invite('kari@ny.example');
        $url = "/sites/{$this->site->public_id}/settings/invitations/".SiteInvitation::sole()->id;
        $this->post($url)->assertSessionHas('status');
        $second = $this->sentLink();
        $this->assertNotSame($first, $second);
        $this->delete($url)->assertSessionHas('status');
        $this->signOut();
        $this->get($first)->assertNotFound();
        $this->get($second)->assertNotFound();

        $link = $this->invite('kari@ny.example');
        $this->signOut();
        $this->delete($link)->assertOk()->assertSee('Du har takket nei');
        $this->assertDatabaseCount('site_invitations', 0);
        $this->assertDatabaseMissing('users', ['email' => 'kari@ny.example']);
    }

    public function test_an_invitation_stops_working_after_a_week_and_is_deleted_after_a_month(): void
    {
        $link = $this->invite('kari@ny.example');
        $this->travel(8)->days();
        $this->get(route('settings.sharing', $this->site))->assertSee('Lenken er utløpt');
        $this->signOut();
        $this->get($link)->assertNotFound();
        $this->post($link, ['name' => 'Kari', 'password' => self::PASSWORD]);
        $this->assertDatabaseMissing('users', ['email' => 'kari@ny.example']);

        $this->artisan('stats:maintain')->assertSuccessful();
        $this->assertDatabaseCount('site_invitations', 1);
        $this->travel(23)->days();
        $this->artisan('stats:maintain')->assertSuccessful();
        $this->assertDatabaseCount('site_invitations', 0);
    }

    public function test_a_guest_of_two_companies_stays_until_the_last_one_is_gone(): void
    {
        $business = $this->owner();
        $other = Site::factory()->create(['account_id' => $business->account_id, 'domain' => 'annen.example']);
        $this->post($this->inviteAsGuest('kari@ny.example'), ['name' => 'Kari', 'password' => self::PASSWORD]);
        $kari = User::firstWhere('email', 'kari@ny.example');
        $this->invite($kari->email, by: $business, site: $other);
        $this->actingAs($kari->fresh())->post('/invitations/'.SiteInvitation::sole()->id.'/accept');
        $this->assertSame(2, $kari->visibleSites()->count());

        $this->actingAs($business)->delete("/sites/{$this->site->public_id}/settings/clients/{$kari->id}")->assertNotFound();
        $this->actingAs($this->agency)->delete("/sites/{$this->site->public_id}/settings/clients/{$kari->id}")->assertSessionHasNoErrors();
        $this->actingAs($kari->fresh())->get(route('dashboard', $this->site))->assertNotFound();
        $this->get(route('dashboard', $other))->assertOk();

        // Leaving the last one also deletes the login.
        $this->delete("/account/shared/{$other->public_id}")->assertRedirect('/login');
        $this->assertGuest();
        $this->assertModelMissing($kari);
    }

    public function test_removing_access_never_touches_someone_with_their_own_account(): void
    {
        $owner = $this->owner();
        $own = Site::factory()->create(['account_id' => $owner->account_id]);
        $owner->invitedSites()->attach($this->site);

        $this->actingAs($this->agency)->delete("/sites/{$this->site->public_id}/settings/clients/{$owner->id}")->assertSessionHasNoErrors();
        $this->assertModelExists($owner);
        $owner->invitedSites()->attach($this->site);
        $this->actingAs($owner->fresh())->get('/account')->assertSee('Nordlys Web');
        $this->delete("/account/shared/{$own->public_id}")->assertNotFound();
        $this->delete("/account/shared/{$this->site->public_id}")->assertRedirect();
        $this->assertAuthenticated();
        $this->get(route('dashboard', $this->site))->assertNotFound();

        $owner->invitedSites()->attach($this->site);
        $this->actingAs($this->agency)->delete(route('settings.destroy', $this->site), ['confirm' => 'fjordvik.example'])->assertSessionHasNoErrors();
        $this->assertModelExists($owner);
        $this->delete("/company/users/{$owner->id}")->assertNotFound();
    }

    public function test_a_colleague_who_is_removed_keeps_what_others_share(): void
    {
        $owner = $this->owner();
        $own = Site::factory()->create(['account_id' => $owner->account_id]);
        [$shared, $plain] = User::factory()->count(2)->create(['account_id' => $owner->account_id]);
        $shared->invitedSites()->attach($this->site);

        $this->actingAs($owner)->delete("/company/users/{$shared->id}")->assertSessionHasNoErrors();
        $this->delete("/company/users/{$plain->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($plain);
        $this->actingAs($shared->fresh())->get(route('dashboard', $own))->assertNotFound();
        $this->get(route('dashboard', $this->site))->assertOk();
        $this->get('/company')->assertForbidden();
    }

    public function test_colleagues_and_those_who_have_access_are_not_invited_again(): void
    {
        $colleague = User::factory()->create(['account_id' => $this->agency->account_id]);
        $guest = User::factory()->client()->create();
        $this->site->clients()->attach($guest);
        foreach ([$colleague, $guest] as $user) {
            $this->actingAs($this->agency)->post($this->clients(), ['name' => 'x', 'email' => $user->email])->assertSessionHasErrors('email');
        }

        // Invited the old way, and has not chosen a password yet.
        Invitations::send($guest, $this->agency->account, $this->site);
        $this->post($this->clients(), ['name' => 'x', 'email' => $guest->email])->assertSessionHasNoErrors()->assertSessionMissing('invitation_link');
        $this->assertDatabaseCount('site_invitations', 0);
    }

    public function test_a_closed_account_gives_its_guests_no_reason_and_leaves_their_own_sites_alone(): void
    {
        $owner = $this->owner();
        $own = Site::factory()->create(['account_id' => $owner->account_id]);
        $owner->invitedSites()->attach($this->site);
        InvoicePlan::forceCreate(['account_id' => $this->agency->account_id, 'unpaid_since' => now(), 'closed_at' => now()]);

        $this->actingAs($owner);
        foreach ([$this->get(route('dashboard', $this->site))->assertStatus(503), $this->get('/sites')->assertSee('Ikke tilgjengelig')] as $page) {
            $this->assertDoesNotMatchRegularExpression('/betal|faktura|stengt/i', $page->getContent());
        }
        $this->get(route('dashboard', $own))->assertOk();
    }

    private function owner(): User
    {
        return User::factory()->create()->fresh();
    }

    private function clients(?Site $site = null): string
    {
        return '/sites/'.($site ?? $this->site)->public_id.'/settings/clients';
    }

    /** Returns the link in the email. */
    private function invite(string $email, array $fields = [], ?User $by = null, ?Site $site = null): string
    {
        $this->actingAs($by ?? $this->agency)->post($this->clients($site), $fields + ['name' => 'Kari', 'email' => $email])->assertSessionHasNoErrors()->assertSessionHas('status');

        return $this->sentLink();
    }

    private function inviteAsGuest(string $email): string
    {
        return tap($this->invite($email), fn () => $this->signOut());
    }

    private function sentLink(): string
    {
        return Notification::sent(new AnonymousNotifiable, InvitedToSite::class)->last()->toMail()->actionUrl;
    }

    private function signOut(): void
    {
        auth()->logout();
        session()->flush();
    }

    private function assertCanOnlyLook(): void
    {
        $base = "/sites/{$this->site->public_id}";
        $this->get("$base/weekly-report")->assertOk()->assertDontSee('Legg til mottaker');
        foreach (['', '/tracking-code', '/leads', '/google', '/sharing', '/public'] as $page) {
            $this->get("$base/settings$page")->assertForbidden();
        }
        foreach ([
            $this->patch("$base/settings", ['name' => 'x', 'domain' => 'x.no']), $this->post("$base/settings/link"), $this->post("$base/settings/clients", ['name' => 'x', 'email' => 'x@x.no']),
            $this->post("$base/goals", []), $this->post("$base/funnels", []), $this->post("$base/views", []), $this->patch("$base/weekly-report", []), $this->delete("$base/settings", ['confirm' => $this->site->domain]),
        ] as $response) {
            /** @var TestResponse $response */
            $response->assertForbidden();
        }
    }
}
