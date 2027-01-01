<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class AccountCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_command_works_without_questions_and_gives_a_link_for_choosing_a_password(): void
    {
        $exitCode = Artisan::call('account:create', ['--company' => 'Fjordvik Rør', '--name' => 'Kari', '--email' => 'Kari@fjordvik.example', '--no-interaction' => true]);
        $this->assertSame(0, $exitCode);
        $user = User::firstWhere('email', 'kari@fjordvik.example');
        $this->assertSame('standalone', $user->account->type);

        $this->assertSame(1, preg_match('#https?://\S+/nytt-passord/([^?\s]+)\S*#', Artisan::output(), $link));
        $this->get($link[0])->assertOk()->assertSee('name="invitation"', false);
        $this->post('/nytt-passord', ['token' => $link[1], 'email' => $user->email, 'password' => 'et-langt-passord', 'invitation' => 1])->assertRedirect('/oversikt');
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_command_says_what_is_missing(): void
    {
        $this->artisan('account:create', ['--name' => 'Kari', '--no-interaction' => true])
            ->expectsOutputToContain('Missing --company.')->expectsOutputToContain('Missing --email.')->assertFailed();
        $this->assertDatabaseCount('accounts', 0);
    }

    /** The command field in Forge has no terminal, but does not pass --no-interaction either. */
    public function test_the_command_never_asks_without_a_terminal(): void
    {
        $result = Process::path(base_path())->run([PHP_BINARY, 'artisan', 'account:create', '--name=Kari']);

        $this->assertSame(1, $result->exitCode());
        $this->assertStringContainsString('Missing --company.', $result->output());
        $this->assertStringNotContainsString('--type', $result->output());
    }

    public function test_anyone_can_register_when_registration_is_open(): void
    {
        config(['kundevink.registration' => true]);
        $this->get('/registrer')->assertOk();

        $this->post('/registrer', ['type' => 'standalone', 'company' => 'Fjordvik Rør', 'name' => 'Kari', 'email' => 'kari@fjordvik.example', 'password' => 'et-langt-passord'])
            ->assertSessionHasNoErrors()->assertRedirect('/nettsteder/nytt');
        $this->assertAuthenticatedAs(User::firstWhere('email', 'kari@fjordvik.example'));
        $this->get('/nettsteder/nytt')->assertOk();
    }

    public function test_only_logins_and_registrations_that_succeed_are_counted_on_our_own_site(): void
    {
        $site = Site::factory()->create(['domain' => 'localhost']);
        config(['kundevink.own_site' => $site->public_id, 'kundevink.registration' => true]);
        $user = User::factory()->create(['password' => 'et-langt-passord']);
        $names = fn () => DB::table('incoming_hits')->orderBy('id')->pluck('payload')->map(fn (string $hit) => json_decode($hit, true)['name'])->all();
        $login = fn (array $data) => $this->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64) Firefox/140.0')->post('/logg-inn', ['email' => $user->email, ...$data]);

        foreach (['/', '/personvern', '/help', '/registrer'] as $page) {
            $this->get($page)->assertSee('/k.js');
        }
        $this->get('/help/search?q=noe')->assertDontSee('/k.js');
        $this->get('/glemt-passord')->assertDontSee('/k.js');
        $this->get('/logg-inn')->assertSee('data-site="'.$site->public_id.'"', false);
        $login(['password' => 'feil-passord', 'counted' => 1]);
        $this->assertSame([], $names());

        $login(['password' => 'et-langt-passord', 'counted' => 1])->assertRedirect('/oversikt');
        $this->assertSame(['Logget inn'], $names());
        $this->assertStringNotContainsString($user->email, DB::table('incoming_hits')->value('payload'));
        $this->get('/oversikt')->assertDontSee('/k.js');

        auth()->logout();
        $login(['password' => 'et-langt-passord'])->assertRedirect('/oversikt');
        $this->assertCount(1, $names());

        auth()->logout();
        $this->post('/registrer', ['type' => 'standalone', 'company' => 'Fjordvik Rør', 'name' => 'Kari', 'email' => 'kari@fjordvik.example', 'password' => 'et-langt-passord', 'counted' => 1]);
        $this->assertSame(['Logget inn', 'Opprettet konto'], $names());
    }
}
