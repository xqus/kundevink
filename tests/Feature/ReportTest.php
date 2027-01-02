<?php

namespace Tests\Feature;

use App\Mail\MondayReport;
use App\Models\Site;
use App\Models\User;
use App\Reports\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mailer\Bridge\Mailgun\Transport\MailgunApiTransport;
use Symfony\Component\Mailer\Exception\TransportException;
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
                'pageviews' => 1, 'leads' => (int) ($i < $phoned), 'source' => 'Google', 'entry_path' => '/']);
            $event = ['site_id' => $site->id, 'visit_id' => $id, 'day' => $day, 'hour' => 9, 'occurred_at' => $day, 'path' => '/'];
            DB::table('events')->insert(['kind' => 'pageview', 'name' => '', 'is_lead' => false] + $event);
            if ($i < $phoned) {
                DB::table('events')->insert(['kind' => 'action', 'name' => 'phone', 'is_lead' => true] + $event);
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

        $this->artisan('reports:send')->assertSuccessful();
        $this->artisan('reports:send')->assertSuccessful();

        Mail::assertSentCount(1);
        Mail::assertSent(MondayReport::class, function (MondayReport $mail) use ($site) {
            $mail->assertHasSubject('Uka di på nett: 3 kundevink');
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
            $this->artisan('reports:send')->assertSuccessful();
            Mail::assertSentCount($sent);
        }
    }

    public function test_an_agencys_client_gets_the_report_in_the_agencys_name(): void
    {
        Mail::fake();
        $this->travelTo('2026-11-16 06:05:00');
        $agency = User::factory()->whiteLabel('Nordlys Web')->create();
        $agency->account->update(['reply_to' => 'post@nordlys.example']);
        $this->visits($this->site($agency), '2026-11-11', 4, 1);
        $this->artisan('reports:send');

        Mail::assertSent(MondayReport::class, function (MondayReport $mail) {
            $mail->assertHasSubject('Uka di på nett: 1 kundevink');
            $mail->assertFrom(config('mail.from.address'), 'Nordlys Web');
            $mail->assertHasReplyTo('post@nordlys.example');
            $mail->assertSeeInHtml('Hilsen Nordlys Web');
            $mail->assertDontSeeInHtml(config('app.name'));

            return true;
        });
    }

    public function test_without_white_label_the_report_comes_from_us_whatever_is_stored_on_the_account(): void
    {
        config(['product.contact_email' => 'post@eksempel.example']);
        $site = $this->site();
        $site->account->update(['name' => 'Fjordvik Rør', 'reply_to' => 'post@fjordvik.example', 'logo_path' => 'logos/gammel.png']);

        $mail = new MondayReport(Report::latest($site->fresh()));
        $mail->assertFrom(config('mail.from.address'), config('app.name'));
        $mail->assertHasReplyTo('post@eksempel.example');
        $mail->assertSeeInHtml('Hilsen '.config('app.name'));
    }

    public function test_a_quiet_week_is_told_as_it_is(): void
    {
        Mail::fake();
        $this->travelTo('2026-11-16 06:05:00');
        $site = $this->site();
        $this->visits($site, '2026-11-11', 6, 0);
        $this->visits($site, '2026-10-28', 5, 2);
        $this->artisan('reports:send');

        Mail::assertSent(MondayReport::class, function (MondayReport $mail) {
            $mail->assertHasSubject('Ingen kundevink forrige uke');
            $mail->assertSeeInHtml('De siste fire ukene kom det 2 kundevink.');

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
        $this->artisan('reports:send');
        Mail::assertNothingSent();

        $this->travelTo('2026-11-02 06:05:00');
        $this->artisan('reports:send');
        Mail::assertSent(MondayReport::class, fn (MondayReport $mail) => $mail->hasSubject('Måneden di på nett: 1 kundevink'));
        Mail::assertSentCount(1);
    }

    public function test_reports_are_kept_for_later_while_no_mail_provider_is_set_up(): void
    {
        config(['mail.default' => 'log']);
        $this->travelTo('2026-11-16 06:05:00');
        $site = $this->site();
        $this->artisan('reports:send')->assertFailed();
        $this->assertDatabaseCount('sent_reports', 0);

        $this->actingAs(User::factory()->create(['account_id' => $site->account_id]));
        foreach (['log', 'mailgun'] as $mailer) {
            config(['mail.default' => $mailer, 'services.mailgun.secret' => null]);
            $this->post(route('reports.test', $site))->assertSessionHas('warning')->assertSessionMissing('status');
        }
    }

    public function test_a_test_report_tells_whether_it_was_sent(): void
    {
        $site = $this->site();
        $this->actingAs($user = User::factory()->create(['account_id' => $site->account_id])->fresh());

        $this->post(route('reports.test', $site))->assertSessionHas('status');
        $sent = Mail::getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame($user->email, $sent->getTo()[0]->getAddress());

        Mail::shouldReceive('to->send')->andThrow(new TransportException('Refused'));
        $this->followingRedirects()->from(route('reports', $site))->post(route('reports.test', $site))
            ->assertOk()->assertSee('data-toast="warning"', false)->assertSee('Testen ble ikke sendt.')->assertDontSee('Testen er sendt');
    }

    public function test_mailgun_gets_the_report_in_the_eu_without_tracking(): void
    {
        config(['mail.default' => 'mailgun', 'services.mailgun.domain' => 'mg.example.com', 'services.mailgun.secret' => 'key']);
        $this->assertSame('mailgun+api://api.eu.mailgun.net?domain=mg.example.com', (string) Mail::getSymfonyTransport());

        $request = [];
        Mail::setSymfonyTransport(new MailgunApiTransport('key', 'mg.example.com', 'eu', new MockHttpClient(
            function (string $method, string $url, array $options) use (&$request): MockResponse {
                for ($body = ''; ($part = $options['body'](8192)) !== '';) {
                    $body .= $part;
                }
                $request = ['url' => $url, 'body' => $body];

                return new MockResponse('{"id": "1", "message": "Queued"}');
            }
        )));
        Storage::fake('public')->put('logos/nordlys.png', 'logo');
        $agency = User::factory()->whiteLabel('Nordlys Web')->create();
        $agency->account->update(['logo_path' => 'logos/nordlys.png']);
        $site = $this->site($agency);
        Mail::to('kari@example.com')->send(new MondayReport(Report::latest($site), $site->recipients()->first()));

        $this->assertSame('https://api.eu.mailgun.net/v3/mg.example.com/messages', $request['url']);
        foreach (['o:tracking' => 'no', 'h:List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click', 'to' => 'kari@example.com'] as $name => $value) {
            $this->assertMatchesRegularExpression('/name="'.$name.'"\r\n\r\n'.$value.'\r\n/', $request['body']);
        }
        $this->assertStringContainsString('src="cid:nordlys.png"', $request['body']);
    }

    public function test_the_link_in_the_email_works_until_unsubscribing(): void
    {
        $this->travelTo('2026-11-16 06:05:00');
        $site = $this->site();
        $recipient = $site->recipients()->first();
        $this->get('/shared/'.$recipient->token)->assertOk()->assertDontSee('Innstillinger');
        $this->get("/shared/{$recipient->token}/details/page")->assertOk();
        $this->get('/shared/feil')->assertNotFound();

        // Opening the link must not unsubscribe, because mail scanners open links too.
        $this->get('/unsubscribe/'.$recipient->token)->assertOk();
        $this->assertNull($recipient->fresh()->unsubscribed_at);
        $this->post('/unsubscribe/'.$recipient->token, ['List-Unsubscribe' => 'One-Click'])->assertNoContent();
        $this->get('/shared/'.$recipient->token)->assertNotFound();

        Mail::fake();
        $this->artisan('reports:send');
        Mail::assertNothingSent();

        $this->actingAs(User::factory()->create(['account_id' => $site->account_id]))
            ->post("/sites/{$site->public_id}/weekly-report/recipients", ['email' => 'kari@example.com'])->assertSessionHasErrors('email');
    }
}
