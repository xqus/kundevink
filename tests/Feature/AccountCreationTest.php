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
        $this->assertFalse($user->account->hasWhiteLabel());

        $this->assertSame(1, preg_match('#https?://\S+/reset-password/([^?\s]+)\S*#', Artisan::output(), $link));
        $this->get($link[0])->assertOk()->assertSee('name="invitation"', false);
        $this->post('/reset-password', ['token' => $link[1], 'email' => $user->email, 'password' => 'et-langt-passord', 'invitation' => 1])->assertRedirect('/sites');
        $this->assertAuthenticatedAs($user);
    }

    public function test_white_label_is_chosen_when_the_account_is_made_also_with_the_older_type(): void
    {
        foreach (['ny@nordlys.example' => ['--white-label' => true], 'gammel@nordlys.example' => ['--type' => 'agency']] as $email => $options) {
            $this->artisan('account:create', $options + ['--company' => 'Nordlys Web', '--name' => 'Ola', '--email' => $email, '--no-interaction' => true])->assertSuccessful();
            $this->assertTrue(User::firstWhere('email', $email)->account->hasWhiteLabel());
        }
    }

    public function test_white_label_is_turned_on_and_off_for_an_account(): void
    {
        $user = User::factory()->create(['email' => 'kari@fjordvik.example']);
        $user->account->update(['reply_to' => 'post@fjordvik.example']);

        $this->artisan('account:white-label', ['email' => 'Kari@fjordvik.example'])->expectsOutputToContain('White label is on for Eksempel Rørlegger AS')->assertSuccessful();
        $this->assertTrue($user->account->fresh()->hasWhiteLabel());
        $this->artisan('account:white-label', ['email' => 'kari@fjordvik.example', '--off' => true])->expectsOutputToContain('White label is off')->assertSuccessful();
        $this->assertFalse($user->account->fresh()->hasWhiteLabel());
        $this->assertSame('post@fjordvik.example', $user->account->fresh()->reply_to);

        $guest = User::factory()->client()->create();
        $this->artisan('account:white-label', ['email' => $guest->email])->assertFailed();
    }

    public function test_agencies_from_before_keep_their_name_logo_and_reply_address(): void
    {
        $migration = require glob(database_path('migrations/*_add_white_label_to_accounts_table.php'))[0];
        $migration->down();
        DB::table('accounts')->insert([
            ['type' => 'agency', 'name' => 'Nordlys Web', 'reply_to' => 'post@nordlys.example', 'logo_path' => 'logoer/nordlys.png'],
            ['type' => 'standalone', 'name' => 'Fjordvik Rør', 'reply_to' => null, 'logo_path' => null],
        ]);
        $migration->up();

        $this->assertDatabaseHas('accounts', ['name' => 'Nordlys Web', 'white_label' => true, 'reply_to' => 'post@nordlys.example', 'logo_path' => 'logoer/nordlys.png']);
        $this->assertDatabaseHas('accounts', ['name' => 'Fjordvik Rør', 'white_label' => false]);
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
        $this->get('/register')->assertOk();

        $this->post('/register', ['company' => 'Fjordvik Rør', 'name' => 'Kari', 'email' => 'kari@fjordvik.example', 'password' => 'et-langt-passord'])
            ->assertSessionHasNoErrors()->assertRedirect('/sites/new');
        $this->assertAuthenticatedAs(User::firstWhere('email', 'kari@fjordvik.example'));
        $this->get('/sites/new')->assertOk();
    }

    public function test_only_logins_and_registrations_that_succeed_are_counted_on_our_own_site(): void
    {
        $site = Site::factory()->create(['domain' => 'localhost']);
        config(['kundevink.own_site' => $site->public_id, 'kundevink.registration' => true]);
        $user = User::factory()->create(['password' => 'et-langt-passord']);
        $names = fn () => DB::table('incoming_hits')->orderBy('id')->pluck('payload')->map(fn (string $hit) => json_decode($hit, true)['name'])->all();
        $login = fn (array $data) => $this->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64) Firefox/140.0')->post('/login', ['email' => $user->email, ...$data]);

        foreach (['/', '/privacy', '/help', '/register'] as $page) {
            $this->get($page)->assertSee('/k.js');
        }
        $this->get('/help/search?q=noe')->assertDontSee('/k.js');
        $this->get('/forgot-password')->assertDontSee('/k.js');
        $this->get('/login')->assertSee('data-site="'.$site->public_id.'"', false);
        $login(['password' => 'feil-passord', 'counted' => 1]);
        $this->assertSame([], $names());

        $login(['password' => 'et-langt-passord', 'counted' => 1])->assertRedirect('/sites');
        $this->assertSame(['Logget inn'], $names());
        $this->assertStringNotContainsString($user->email, DB::table('incoming_hits')->value('payload'));
        $this->get('/sites')->assertDontSee('/k.js');

        auth()->logout();
        $login(['password' => 'et-langt-passord'])->assertRedirect('/sites');
        $this->assertCount(1, $names());

        auth()->logout();
        $this->post('/register', ['company' => 'Fjordvik Rør', 'name' => 'Kari', 'email' => 'kari@fjordvik.example', 'password' => 'et-langt-passord', 'counted' => 1]);
        $this->assertSame(['Logget inn', 'Opprettet konto'], $names());
    }
}
