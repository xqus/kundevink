<?php

namespace Tests\Feature;

use App\Mail\InvoicesToMake;
use App\Models\InvoicePlan;
use App\Models\Site;
use App\Models\User;
use App\Reports\InvoiceOverview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class InvoiceOverviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['product.prices' => ['site' => 99, 'extra_site' => 29, 'white_label' => 190, 'free_visitors' => 500], 'product.contact_email' => 'oss@eksempel.example']);
        $this->at('2030-03-01 07:03');
        Mail::fake();
    }

    #[TestWith(['2030-01-11 12:00', '2030-02-01'])]
    #[TestWith(['2030-01-12 12:00', '2030-03-01'])]
    // Already the 12th in Norway.
    #[TestWith(['2030-01-11 23:30', '2030-03-01'])]
    public function test_the_first_invoice_is_for_the_first_month_after_three_free_weeks(string $started, string $first): void
    {
        $account = $this->customer('Fjordvik Rør', started: $started)->account;
        $this->assertSame($first, InvoicePlan::firstMonth($account)->toDateString());
    }

    public function test_the_overview_is_sent_once_from_the_morning_of_the_first(): void
    {
        $this->customer('Fjordvik Rør', sites: 3, whiteLabel: true, plan: ['org_number' => '999 888 777']);

        $this->at('2030-03-01 06:59');
        $this->artisan('invoices:send')->assertSuccessful();
        Mail::assertNothingSent();

        $this->at('2030-03-01 07:03');
        $this->artisan('invoices:send')->assertSuccessful();
        $this->artisan('invoices:send')->assertSuccessful();
        Mail::assertSentCount(1);
        Mail::assertSent(InvoicesToMake::class, function (InvoicesToMake $mail): bool {
            $mail->assertTo('oss@eksempel.example')->assertHasSubject('1 faktura å lage i mars: 347 kr');
            foreach (['Fjordvik Rør', 'Org.nr. 999 888 777', 'mars 2030', '2 ekstra nettsteder à 29 kr', '58 kr', 'Whitelabel', '190 kr', 'e-post eller adresse for faktura'] as $text) {
                $mail->assertSeeInHtml($text)->assertSeeInText($text);
            }

            return true;
        });

        $this->at('2030-04-01 07:03');
        $this->artisan('invoices:send')->assertSuccessful();
        Mail::assertSentCount(2);
    }

    public function test_a_failed_email_is_tried_again_with_the_same_invoices(): void
    {
        $plan = $this->customer('Fjordvik Rør', sites: 2, plan: [])->account->invoicePlan;
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('Down'));
        try {
            $this->artisan('invoices:send')->run();
            $this->fail('The command must fail, so that updown.io and Sentry say so.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Down', $e->getMessage());
        }
        $this->assertSame('2030-03-01', $plan->fresh()->next_invoice->toDateString());
        $this->assertFalse(InvoiceOverview::isDone(Carbon::parse('2030-03-01')));
    }

    public function test_no_email_when_there_is_nothing_to_do(): void
    {
        $this->customer('Liten', sites: 1);
        $this->customer('Egen konto', sites: 4, whiteLabel: true, plan: ['state' => 'free']);
        $this->artisan('invoices:send')->assertSuccessful();
        Mail::assertNothingSent();
    }

    public function test_a_missed_month_is_not_lost(): void
    {
        $this->customer('Fjordvik Rør', sites: 2, plan: []);
        $this->at('2030-04-01 07:03');
        $this->assertSame(['mars 2030', 'april 2030'], array_column($this->overview()->invoices, 'period'));
    }

    public function test_an_agreed_price_covers_the_whole_account_until_it_ends(): void
    {
        $this->customer('Nordlys Web', sites: 4, whiteLabel: true, plan: ['months_per_invoice' => 3, 'agreed_price' => 150, 'agreed_through' => '2030-04-01', 'agreed_sites' => 3]);
        $invoice = $this->overview()->invoices[0];

        // Two months as agreed, and one at 99 + 3 × 29 + 190.
        $this->assertSame(2 * 150 + 376, $invoice['amount']);
        $this->assertSame('mars–mai 2030', $invoice['period']);
        $this->assertStringContainsString('til og med april 2030. Etter det er prisen 376 kr', $invoice['notes'][0]);
        $this->assertStringContainsString('Har 4 nettsteder', $invoice['notes'][1]);

        $this->artisan('invoices:send')->assertSuccessful();
        $this->at('2030-05-01 07:03');
        $this->assertSame([], $this->overview()->invoices);
    }

    public function test_those_who_start_next_month_are_shown(): void
    {
        $this->customer('Ny kunde', sites: 2, started: '2030-02-20', plan: []);
        $overview = $this->overview();
        $this->assertSame([], $overview->invoices);
        $this->assertSame([['name' => 'Ny kunde', 'text' => '128 kr for april 2030']], $overview->starting);

        $this->artisan('invoices:send')->assertSuccessful();
        $this->at('2030-04-01 07:03');
        $this->assertTrue($this->overview()->invoices[0]['isFirst']);
    }

    public function test_accounts_nobody_has_decided_about_are_followed_up_and_never_invoiced(): void
    {
        $this->customer('Flere nettsteder', sites: 2, started: '2030-02-20');
        $this->visitors($this->customer('Stor'), 501, 501);
        $this->visitors($this->customer('Bare én måned'), 500, 900);

        $overview = $this->overview();
        $this->assertSame([], $overview->invoices);
        $this->assertSame(['Flere nettsteder', 'Stor'], array_column($overview->followUps, 'name'));
        $this->assertStringContainsString('128 kr i måneden, tidligst fra april 2030', $overview->followUps[0]['text']);
        $this->assertStringContainsString('501 i januar, 501 i februar', $overview->followUps[1]['text']);
    }

    public function test_a_small_site_that_pays_is_pointed_out(): void
    {
        $this->visitors($this->customer('Liten', plan: []), 100, 500);
        $invoice = $this->overview()->invoices[0];
        $this->assertSame(99, $invoice['amount']);
        $this->assertStringContainsString('99 kr mindre', $invoice['notes'][0]);
    }

    public function test_one_small_site_with_white_label_pays_only_for_white_label(): void
    {
        $this->visitors($this->customer('Liten', whiteLabel: true, plan: []), 501, 500);
        $this->visitors($this->customer('Stor', whiteLabel: true, plan: []), 501, 501);
        $invoices = $this->overview()->invoices;
        $this->assertSame([190, 289], array_column($invoices, 'amount'));
        $this->assertSame([], $invoices[0]['notes']);
        // The customer must have agreed before the price goes up.
        $this->assertStringContainsString('sagt ja til 99 kr mer', $invoices[1]['notes'][0]);
    }

    public function test_time_that_was_free_is_not_invoiced_afterwards(): void
    {
        $plan = $this->customer('Venn', sites: 2, plan: ['state' => 'free'])->account->invoicePlan;
        $this->at('2030-09-10 12:00');
        $plan->choose(InvoicePlan::ON);
        $this->assertSame('2030-09-01', $plan->next_invoice->toDateString());
        $this->artisan('invoices:send')->assertSuccessful();
        $plan->choose(InvoicePlan::FREE);
        $plan->choose(InvoicePlan::ON);
        $this->assertSame('2030-10-01', $plan->next_invoice->toDateString());
    }

    public function test_an_unpaid_account_is_in_the_email_until_it_is_paid(): void
    {
        $this->customer('Treg', plan: ['state' => null, 'unpaid_since' => '2030-02-14']);
        $this->artisan('invoices:send')->assertSuccessful();
        Mail::assertSent(InvoicesToMake::class, fn (InvoicesToMake $mail): bool => str_contains($mail->render(), 'Siden 14. februar 2030'));
    }

    private function at(string $time): void
    {
        $this->travelTo(Carbon::parse($time, 'Europe/Oslo'));
    }

    private function overview(): InvoiceOverview
    {
        return new InvoiceOverview(InvoiceOverview::nextMonth());
    }

    /** @param ?array<string, mixed> $plan without "state" the account is invoiced */
    private function customer(string $name, int $sites = 1, bool $whiteLabel = false, string $started = '2030-01-02', ?array $plan = null): User
    {
        $user = User::factory()->create();
        $user->account->forceFill(['name' => $name, 'white_label' => $whiteLabel, 'created_at' => $started])->save();
        Site::factory()->count($sites)->create(['account_id' => $user->account_id]);
        if ($plan !== null) {
            $model = $user->account->invoicePlan()->make()->setRelation('account', $user->account);
            $model->choose(array_key_exists('state', $plan) ? $plan['state'] : InvoicePlan::ON);
            $model->fill($plan)->save();
        }

        return $user->refresh();
    }

    private function visitors(User $user, int $january, int $february): void
    {
        foreach (['2030-01-31' => $january, '2030-02-28' => $february] as $day => $visitors) {
            DB::table('daily_stats')->insert(['site_id' => $user->account->sites()->value('id'), 'dimension' => 'total', 'day' => $day, 'visitors' => $visitors]);
        }
    }
}
