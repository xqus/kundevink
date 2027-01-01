<?php

namespace Tests\Feature;

use App\Mail\MondayReport;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function site(?User $owner = null, array $values = []): Site
    {
        $site = Site::factory()->create(array_filter(['account_id' => $owner?->account_id]) + $values + ['first_hit_at' => '2026-10-01 08:00:00']);
        $site->recipients()->create(['name' => 'Kari', 'email' => 'kari@example.com']);

        return $site;
    }

    private function visits(Site $site, string $day, int $count, int $phoned): void
    {
        for ($i = 0; $i < $count; $i++) {
            $id = DB::table('visits')->insertGetId(['site_id' => $site->id, 'day' => $day, 'hour' => 9, 'visitor' => "$day-$i", 'started_at' => $day, 'last_seen_at' => $day,
                'pageviews' => 1, 'kundevink' => (int) ($i < $phoned), 'source' => 'Google', 'entry_path' => '/']);
            $event = ['site_id' => $site->id, 'visit_id' => $id, 'day' => $day, 'hour' => 9, 'occurred_at' => $day, 'path' => '/'];
            DB::table('events')->insert(['kind' => 'pageview', 'name' => '', 'is_kundevink' => false] + $event);
            if ($i < $phoned) {
                DB::table('events')->insert(['kind' => 'action', 'name' => 'telefon', 'is_kundevink' => true] + $event);
            }
        }
    }

    public function test_the_report_covers_last_week_and_is_sent_once(): void
    {
        Mail::fake();
        $this->travelTo('2026-11-16 06:05:00'); // Monday
        $site = $this->site();
        $this->visits($site, '2026-11-11', 10, 3);
        $this->visits($site, '2026-11-04', 5, 1);
        $this->visits($site, '2026-11-16', 5, 5);

        $this->artisan('kundevink:mandagsmail')->assertSuccessful();
        $this->artisan('kundevink:mandagsmail')->assertSuccessful();

        Mail::assertSentCount(1);
        Mail::assertSent(MondayReport::class, function (MondayReport $mail) use ($site) {
            $mail->assertHasSubject('Uka di på nett: 3 kunder tok kontakt');
            $mail->assertFrom(config('mail.from.address'), config('app.name'));
            $mail->assertSeeInHtml('Det er to flere enn uka før. Alle kom fra Google.');
            $mail->assertSeeInHtml('10 besøk fra 10 besøkende');
            $mail->assertSeeInHtml('Trykket på telefonnummer');
            $this->assertStringContainsString(config('app.name'), strip_tags($mail->render()));
            $this->assertStringNotContainsString('Kundevink', explode('</h1>', strip_tags($mail->render(), '<h1>'))[0]);
            $mail->assertSeeInHtml(route('shared', $site->recipients()->first()->token));
            $mail->assertSeeInText('Meld deg av');

            return true;
        });
    }

    public function test_the_report_comes_on_monday_morning_where_the_site_belongs(): void
    {
        Mail::fake();
        $this->site(values: ['timezone' => 'America/New_York']);
        $this->site(values: ['timezone' => 'Asia/Tokyo']);

        foreach (['2026-11-15 22:05:00' => 1, '2026-11-16 06:05:00' => 1, '2026-11-16 12:05:00' => 2] as $time => $sent) {
            $this->travelTo($time);
            $this->artisan('kundevink:mandagsmail')->assertSuccessful();
            Mail::assertSentCount($sent);
        }
    }

    public function test_an_agencys_client_gets_the_report_in_the_agencys_name(): void
    {
        Mail::fake();
        $this->travelTo('2026-11-16 06:05:00');
        $agency = User::factory()->agency('Nordlys Web')->create();
        $agency->account->update(['reply_to' => 'post@nordlys.example']);
        $this->visits($this->site($agency), '2026-11-11', 4, 1);
        $this->artisan('kundevink:mandagsmail');

        Mail::assertSent(MondayReport::class, function (MondayReport $mail) {
            $mail->assertHasSubject('Uka di på nett: 1 kunde tok kontakt');
            $mail->assertFrom(config('mail.from.address'), 'Nordlys Web');
            $mail->assertHasReplyTo('post@nordlys.example');
            $mail->assertSeeInHtml('Hilsen Nordlys Web');
            $mail->assertDontSeeInHtml(config('app.name'));

            return true;
        });
    }

    public function test_a_quiet_week_is_told_as_it_is(): void
    {
        Mail::fake();
        $this->travelTo('2026-11-16 06:05:00');
        $site = $this->site();
        $this->visits($site, '2026-11-11', 6, 0);
        $this->visits($site, '2026-10-28', 5, 2);
        $this->artisan('kundevink:mandagsmail');

        Mail::assertSent(MondayReport::class, function (MondayReport $mail) {
            $mail->assertHasSubject('Ingen tok kontakt via nettsiden forrige uke');
            $mail->assertSeeInHtml('De siste fire ukene har 2 kunder tatt kontakt.');

            return true;
        });
    }

    public function test_monthly_and_switched_off_reports(): void
    {
        Mail::fake();
        $this->site(values: ['report_frequency' => 'off']);
        $monthly = $this->site(values: ['report_frequency' => 'monthly']);
        $this->visits($monthly, '2026-10-05', 3, 1);

        $this->travelTo('2026-11-09 06:05:00');
        $this->artisan('kundevink:mandagsmail');
        Mail::assertNothingSent();

        $this->travelTo('2026-11-02 06:05:00');
        $this->artisan('kundevink:mandagsmail');
        Mail::assertSent(MondayReport::class, fn (MondayReport $mail) => $mail->hasSubject('Måneden di på nett: 1 kunde tok kontakt'));
        Mail::assertSentCount(1);
    }

    public function test_the_link_in_the_email_works_until_unsubscribing(): void
    {
        $this->travelTo('2026-11-16 06:05:00');
        $site = $this->site();
        $recipient = $site->recipients()->first();
        $this->get('/delt/'.$recipient->token)->assertOk()->assertDontSee('Innstillinger');
        $this->get("/delt/{$recipient->token}/detaljer/side")->assertOk();
        $this->get('/delt/feil')->assertNotFound();

        // Opening the link must not unsubscribe, because mail scanners open links too.
        $this->get('/avmeld/'.$recipient->token)->assertOk();
        $this->assertNull($recipient->fresh()->unsubscribed_at);
        $this->post('/avmeld/'.$recipient->token, ['List-Unsubscribe' => 'One-Click'])->assertNoContent();
        $this->get('/delt/'.$recipient->token)->assertNotFound();

        Mail::fake();
        $this->artisan('kundevink:mandagsmail');
        Mail::assertNothingSent();

        $this->actingAs(User::factory()->create(['account_id' => $site->account_id]))
            ->post("/n/{$site->public_id}/mandagsmail/mottakere", ['email' => 'kari@example.com'])->assertSessionHasErrors('email');
    }
}
