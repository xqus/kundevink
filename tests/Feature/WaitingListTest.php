<?php

namespace Tests\Feature;

use App\Mail\WaitingListJoined;
use App\Models\Site;
use App\Models\User;
use App\Models\WaitingListEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WaitingListTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_can_join_once_without_getting_cookies(): void
    {
        $this->get('/')->assertSee('id="waiting-list"', false);
        foreach (['Kari@fjordvik.example', 'kari@fjordvik.example'] as $email) {
            $response = $this->post('/waiting-list', ['email' => $email, 'website' => 'fjordvik.example'])->assertRedirect('/waiting-list/thanks');
            $this->assertSame([], $response->headers->getCookies());
        }
        $this->assertSame([], $this->get('/waiting-list/thanks')->assertOk()->headers->getCookies());

        $this->assertSame(['kari@fjordvik.example'], WaitingListEntry::pluck('email')->all());
        $this->assertDatabaseHas('waiting_list', ['website' => 'fjordvik.example']);
    }

    public function test_we_get_one_email_about_each_new_place(): void
    {
        config(['product.contact_email' => 'post@eksempel.example']);
        Mail::fake();
        foreach (['ugyldig', 'kari@fjordvik.example', 'kari@fjordvik.example'] as $email) {
            $this->post('/waiting-list', ['email' => $email, 'website' => 'fjordvik.example/?a=1&b=2']);
        }

        Mail::assertSentCount(1);
        Mail::assertSent(WaitingListJoined::class, function (WaitingListJoined $mail): bool {
            $mail->assertTo('post@eksempel.example')->assertHasReplyTo('kari@fjordvik.example')
                ->assertHasSubject('Ny på ventelisten: kari@fjordvik.example')
                ->assertSeeInText('fjordvik.example/?a=1&b=2')->assertSeeInText('På ventelisten nå: 1');

            return true;
        });
    }

    public function test_the_place_is_kept_when_the_email_fails(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

        $this->post('/waiting-list', ['email' => 'kari@fjordvik.example'])->assertRedirect('/waiting-list/thanks');
        $this->assertDatabaseHas('waiting_list', ['email' => 'kari@fjordvik.example']);
    }

    public function test_an_error_is_shown_with_what_was_typed(): void
    {
        $this->post('/waiting-list', ['email' => 'kari@', 'website' => '"fjordvik.example'])->assertUnprocessable()
            ->assertSee('Skriv en gyldig e-postadresse')->assertSee('value="kari@"', false)->assertSee('"fjordvik.example');
        $this->post('/waiting-list', ['email' => ['x'], 'website' => ['y']])->assertUnprocessable();
        $this->post('/waiting-list')->assertUnprocessable()->assertSee('Fyll ut e-post.');
        $this->assertDatabaseEmpty('waiting_list');
    }

    public function test_programs_that_fill_in_every_field_are_not_stored(): void
    {
        $this->post('/waiting-list', ['email' => 'bot@spam.example', 'subject' => 'Buy now'])->assertRedirect('/waiting-list/thanks');
        $this->assertDatabaseEmpty('waiting_list');
    }

    public function test_the_list_is_closed_when_anyone_can_register(): void
    {
        config(['product.registration' => true]);
        $this->get('/')->assertDontSee('waiting-list');
        $this->post('/waiting-list', ['email' => 'kari@fjordvik.example'])->assertNotFound();
    }

    public function test_a_new_place_is_counted_once_and_without_the_address(): void
    {
        $site = Site::factory()->create(['domain' => 'localhost']);
        config(['product.own_site' => $site->public_id]);
        $this->get('/')->assertSee('data-site-ignore', false)->assertSee('data-counted', false);

        $this->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64) Firefox/140.0');
        foreach (['ugyldig', 'kari@fjordvik.example', 'kari@fjordvik.example'] as $email) {
            $this->post('/waiting-list', ['email' => $email, 'website' => 'fjordvik.example', 'counted' => 1]);
        }
        $hits = DB::table('incoming_hits')->pluck('payload');
        $this->assertCount(1, $hits);
        $this->assertStringContainsString('Joined waiting list', $hits[0]);
        $this->assertStringNotContainsString('fjordvik', $hits[0]);
    }

    public function test_the_command_lists_and_removes_and_an_account_ends_the_wait(): void
    {
        foreach (['kari@fjordvik.example', 'ola@nordlys.example'] as $email) {
            WaitingListEntry::create(['email' => $email]);
        }
        $this->artisan('waiting-list')->expectsOutputToContain('On the waiting list: 2')->expectsOutputToContain('ola@nordlys.example')->assertSuccessful();
        $this->artisan('waiting-list', ['--remove' => 'Kari@fjordvik.example'])->assertSuccessful();
        $this->artisan('waiting-list', ['--remove' => 'kari@fjordvik.example'])->assertFailed();

        User::factory()->create(['email' => 'Ola@nordlys.example']);
        $this->assertDatabaseEmpty('waiting_list');
    }
}
