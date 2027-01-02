<?php

namespace Tests\Feature;

use App\Mail\MondayReport;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CustomerAccountsTest extends TestCase
{
    use RefreshDatabase;

    /** Words that would tell a guest why a dashboard is closed. */
    private const TELLING = '/betal|faktura|stengt|payment|invoice|unpaid|closed/i';

    private User $owner;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['email' => 'kari@fjordvik.example'])->fresh();
        $this->site = Site::factory()->create(['account_id' => $this->owner->account_id, 'first_hit_at' => now()->subMonth()]);
        $this->site->forceFill(['share_token' => 'delt-lenke', 'is_public' => true, 'public_parts' => ['visitors']])->save();
    }

    public function test_only_someone_given_access_by_the_command_finds_the_admin_pages(): void
    {
        $account = $this->owner->account;
        $pages = ['/admin', '/admin/invoices', "/admin/accounts/{$account->id}"];
        foreach ($pages as $page) {
            $this->get($page)->assertRedirect('/login');
        }
        $this->actingAs($this->owner);
        foreach ($pages as $page) {
            $this->get($page)->assertNotFound();
        }
        $this->patch("/admin/accounts/{$account->id}", ['state' => 'free', 'months_per_invoice' => 1])->assertNotFound();
        $this->patch("/admin/accounts/{$account->id}/payment", ['payment' => 'paid'])->assertNotFound();
        // No form can give it either.
        $this->owner->update(['name' => 'Kari']);
        $this->assertNotContains('is_admin', $this->owner->getFillable());
        $this->get('/account')->assertDontSee('/admin');

        $admin = $this->admin();
        foreach ($pages as $page) {
            $this->actingAs($admin)->get($page)->assertOk();
        }
        $this->artisan('user:admin', ['email' => $admin->email, '--off' => true])->assertSuccessful();
        $this->actingAs($admin->fresh())->get('/admin')->assertNotFound();
        $this->artisan('user:admin', ['email' => 'ingen@fjordvik.example'])->assertFailed();
    }

    public function test_how_an_account_is_invoiced_is_changed_on_its_page(): void
    {
        $this->actingAs($this->admin());
        $this->save(['state' => 'on', 'months_per_invoice' => 6, 'agreed_price' => 150, 'agreed_through' => '2031-06', 'next_invoice' => '2031-01', 'invoice_org_number' => '999888777'])->assertSessionHasNoErrors();
        $plan = $this->owner->account->invoicePlan()->sole();
        $this->assertSame(['2031-01-01', '2031-01-01', '2031-06-01', '999 888 777'], [$plan->first_invoice->toDateString(), $plan->next_invoice->toDateString(), $plan->agreed_through->toDateString(), $plan->org_number]);

        $this->save(['state' => 'gratis'])->assertSessionHasErrors('state');
        $this->save(['agreed_through' => 'juni'])->assertSessionHasErrors('agreed_through');
        $this->save(['invoice_org_number' => '123'])->assertSessionHasErrors('invoice_org_number');
        $this->save(['state' => null]);
        $this->assertNull($plan->fresh()->next_invoice);
    }

    public function test_free_for_good_clears_the_payment_mark_and_asks_for_nothing(): void
    {
        $this->mark('closed');
        $this->save(['state' => 'free']);
        $this->patch("/admin/accounts/{$this->owner->account_id}/payment", ['payment' => 'unpaid'])->assertStatus(422);

        $this->actingAs($this->owner->fresh());
        $this->get(route('dashboard', $this->site))->assertOk()->assertDontSee('id="payment"', false);
        $this->get('/company')->assertOk()->assertDontSee('Fakturaopplysninger');
    }

    public function test_the_customer_fills_in_who_the_invoice_goes_to_and_nothing_else(): void
    {
        $this->actingAs($this->owner)->patch('/company/invoice-details', [
            'invoice_name' => 'Fjordvik Rør AS', 'invoice_org_number' => '999 888 777', 'invoice_email' => 'faktura@fjordvik.example',
            'state' => 'free', 'agreed_price' => 0, 'closed_at' => null,
        ])->assertSessionHasNoErrors();
        $plan = $this->owner->account->invoicePlan()->sole();
        $this->assertSame(['Fjordvik Rør AS', '999 888 777', null, null], [$plan->name, $plan->org_number, $plan->state, $plan->agreed_price]);
        $this->get('/company')->assertSee('faktura@fjordvik.example');

        $this->actingAs(User::factory()->client()->create())->patch('/company/invoice-details', [])->assertForbidden();
    }

    public function test_an_unpaid_account_works_and_only_its_own_people_are_told(): void
    {
        $this->mark('unpaid');
        $this->actingAs($this->owner->fresh())->get(route('dashboard', $this->site))->assertOk()->assertSee('id="payment"', false);

        $this->actingAs($this->guest())->get(route('dashboard', $this->site))->assertOk()->assertDontSee('id="payment"', false);
        auth()->logout();
        $this->get('/shared/delt-lenke')->assertOk()->assertDontSee('id="payment"', false);
        $this->get(route('public', $this->site->public_id))->assertOk();
    }

    public function test_guests_of_a_closed_account_get_a_general_error_that_never_mentions_payment(): void
    {
        $guest = $this->guest();
        $recipient = $this->site->recipients()->create(['email' => 'jon@fjordvik.example'])->refresh();
        $this->mark('closed');

        $this->actingAs($guest);
        foreach (['dashboard', 'leads', 'visits', 'live', 'live.map', 'reports', 'reports.preview', 'goals', 'funnels'] as $page) {
            $this->assertSaysNothing($this->get(route($page, $this->site)));
        }
        // With several sites, the page that lists them.
        Site::factory()->create(['domain' => 'annen.example'])->clients()->attach($guest);
        $this->get('/sites')->assertOk()->assertSee('Ikke tilgjengelig');
        $this->assertDoesNotMatchRegularExpression(self::TELLING, $this->get('/sites')->getContent());

        auth()->logout();
        foreach (['/shared/delt-lenke', '/shared/delt-lenke/details/page', '/shared/delt-lenke/search-terms', "/shared/{$recipient->token}", route('public', $this->site->public_id)] as $page) {
            $this->assertSaysNothing($this->get($page));
        }
        $this->get("/unsubscribe/{$recipient->token}")->assertOk();
    }

    public function test_the_owner_of_a_closed_account_still_reaches_the_account_and_settings_and_gets_everything_back(): void
    {
        $this->mark('closed');
        $this->actingAs($this->owner->fresh());
        $this->get(route('dashboard', $this->site))->assertForbidden()->assertSee('Dashbordet er stengt');
        $this->get('/company')->assertOk()->assertSee('id="payment"', false)->assertSee('id="invoice-details"', false);
        $this->get(route('settings', $this->site))->assertOk();

        $this->mark('paid');
        $this->actingAs($this->owner->fresh())->get(route('dashboard', $this->site))->assertOk()->assertDontSee('id="payment"', false);
    }

    public function test_a_closed_account_gets_no_monday_email(): void
    {
        $this->site->recipients()->create(['email' => 'jon@fjordvik.example']);
        $this->travelTo(Carbon::parse('next monday 08:00', 'Europe/Oslo'));
        Mail::fake();
        $this->mark('closed');
        $this->artisan('reports:send')->assertSuccessful();
        Mail::assertNothingSent();
        $this->mark('unpaid');
        $this->artisan('reports:send')->assertSuccessful();
        Mail::assertSent(MondayReport::class, 1);
    }

    private function assertSaysNothing(TestResponse $response): void
    {
        $response->assertStatus(503)->assertSee('Dashbordet er ikke tilgjengelig akkurat nå');
        $this->assertDoesNotMatchRegularExpression(self::TELLING, $response->getContent());
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $this->artisan('user:admin', ['email' => $admin->email])->assertSuccessful();

        return $admin->fresh();
    }

    private function guest(): User
    {
        $guest = User::factory()->client()->create();
        $this->site->clients()->attach($guest);

        return $guest->fresh();
    }

    private function mark(string $payment): void
    {
        $this->actingAs($this->admin())->patch("/admin/accounts/{$this->owner->account_id}/payment", ['payment' => $payment])->assertSessionHasNoErrors()->assertRedirect();
    }

    private function save(array $fields): TestResponse
    {
        return $this->patch("/admin/accounts/{$this->owner->account_id}", $fields + ['months_per_invoice' => 1]);
    }
}
