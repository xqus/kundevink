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
            $mail->assertHasSubject('Uka di på nett: 10 besøkende og 3 kundevink');
            $mail->assertFrom(config('mail.from.address'), config('app.name'));
            $mail->assertSeeInHtml('10 besøkende</span> var innom nettsiden forrige uke.', false);
            $mail->assertSeeInHtml('Det er fem flere enn uka før. Onsdag var den travleste dagen, de fleste fant deg på Google, og nettsiden ga tre kundevink.');
            $mail->assertSeeInHtml('▲ 5 flere</b> enn uka før', false);
            $mail->assertSeeInHtml('Et trykk på telefonnummeret betyr ikke alltid at samtalen ble gjennomført.');
            $mail->assertSeeInHtml('Vi tar vare på dem som besøker deg.');
            $mail->assertSeeInHtml('trykket på telefon&shy;nummer', false);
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
            $mail->assertHasSubject('Uka di på nett: 4 besøkende og 1 kundevink');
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
            $mail->assertHasSubject('Uka di på nett: 6 besøkende');
            $mail->assertSeeInHtml('Det kom ingen kundevink forrige uke, men de siste fire ukene har det kommet to.');
            $mail->assertDontSeeInHtml('samtalen ble gjennomført');

            return true;
        });
    }

    public function test_a_first_week_has_nothing_to_compare_with_and_search_terms_need_a_connection(): void
    {
        $this->travelTo('2026-11-16 06:05:00');
        $site = $this->site();
        $this->visits($site, '2026-11-11', 4, 0);
        DB::table('search_terms')->insert(['site_id' => $site->id, 'day' => '2026-11-11', 'term' => 'rørlegger bergen', 'clicks' => 7, 'impressions' => 90, 'position' => 3]);

        $mail = new MondayReport(Report::latest($site));
        $mail->assertSeeInHtml('Dette er den første uka vi teller, så det er ingenting å sammenligne med ennå.');
        $mail->assertSeeInHtml('Første uke med tall');
        $mail->assertDontSeeInHtml('rørlegger bergen');

        $site->searchConnection()->create(['refresh_token' => 'x', 'property' => 'sc-domain:example.com']);
        $this->travelTo('2026-11-13 12:00:00');
        (new MondayReport(Report::upcoming($site)))->assertSeeInHtml('Det har ikke kommet noen kundevink så langt.');
        $this->travelTo('2026-11-16 06:05:00');
        (new MondayReport(Report::latest($site->fresh())))->assertSeeInHtml('Dette søkte de på i Google')->assertSeeInHtml('rørlegger bergen');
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
        Mail::assertSent(MondayReport::class, fn (MondayReport $mail) => $mail->hasSubject('Måneden di på nett: 3 besøkende og 1 kundevink'));
        Mail::assertSentCount(1);
    }

    public function test_the_preview_is_the_next_email_with_the_numbers_so_far(): void
    {
        $this->travelTo('2026-11-14 12:00:00'); // Saturday
        $site = $this->site();
        $this->visits($site, '2026-11-04', 5, 1);
        $this->visits($site, '2026-11-11', 10, 3);

        $mail = new MondayReport(Report::upcoming($site));
        $mail->assertHasSubject('Test: Uka di på nett: 10 besøkende og 3 kundevink');
        foreach (['assertSeeInHtml', 'assertSeeInText'] as $assertSee) {
            $mail->$assertSee('Forhåndsvisning av mandagsmailen som kommer 16. november. Uka er ikke ferdig, så tallene er fra mandag 9. november til nå.');
            $mail->$assertSee('så langt denne uka');
        }
        $mail->assertDontSeeInHtml('enn uka før');
        $mail->assertSeeInHtml('Så langt denne uka');
        $mail->assertSeeInHtml('Dagene som ikke har vært, er tomme.');
        $this->actingAs(User::factory()->create(['account_id' => $site->account_id])->fresh());
        $this->get(route('reports', $site))->assertOk()->assertSee('Emne: Uka di på nett: 10 besøkende og 3 kundevink');
        $this->get(route('reports.preview', $site))->assertOk()->assertSee('Forhåndsvisning av mandagsmailen');

        // The whole week is over, and the email has not gone out yet.
        $this->travelTo('2026-11-16 05:30:00');
        $finished = new MondayReport(Report::upcoming($site));
        $finished->assertSeeInHtml('som kommer 16. november.');
        $finished->assertDontSeeInHtml('er ikke ferdig');
        $finished->assertSeeInHtml('Det er fem flere enn uka før.');
    }

    public function test_the_preview_covers_the_period_the_next_email_will_cover(): void
    {
        $weekly = $this->site();
        $monthly = $this->site(values: ['report_frequency' => 'monthly']);
        $new = $this->site(values: ['report_frequency' => 'monthly', 'first_hit_at' => '2026-11-01 08:00:00']);

        foreach ([
            [$weekly, '2026-11-16 08:30:00', '2026-11-16', '2026-11-22', '2026-11-23'],
            [$monthly, '2026-11-01 12:00:00', '2026-10-01', '2026-10-31', '2026-11-02'],
            [$monthly, '2026-11-14 12:00:00', '2026-11-01', '2026-11-30', '2026-12-07'],
            // The email on 2 November is skipped, because the site had no visits in October.
            [$new, '2026-11-01 12:00:00', '2026-11-01', '2026-11-30', '2026-12-07'],
        ] as [$site, $now, $from, $to, $sendsOn]) {
            $this->travelTo($now);
            $report = Report::upcoming($site);
            $this->assertSame([$from, $to, $sendsOn], [$report->from->toDateString(), $report->to->toDateString(), $report->sendsOn->toDateString()]);
        }
    }

    public function test_only_a_site_that_has_had_visits_is_told_that_the_code_may_be_missing(): void
    {
        $this->travelTo('2026-11-14 12:00:00');
        $new = $this->site(values: ['first_hit_at' => null]);
        (new MondayReport(Report::upcoming($new)))->assertDontSeeInHtml('falt ut')->assertSeeInHtml('når de første besøkene er registrert');
        (new MondayReport(Report::latest($this->site())))->assertSeeInHtml('falt ut');
    }

    public function test_a_report_that_stopped_halfway_is_not_sent_again_but_counts_as_a_failure(): void
    {
        Mail::fake();
        $this->travelTo('2026-11-16 06:05:00');
        $this->site();
        $this->artisan('reports:send')->assertSuccessful();
        DB::table('sent_reports')->update(['sent_at' => null]);
        $this->artisan('reports:send')->assertFailed();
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
