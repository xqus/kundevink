<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class AccountCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_command_works_without_questions_and_gives_a_link_for_choosing_a_password(): void
    {
        $exitCode = Artisan::call('kundevink:konto', ['--bedrift' => 'Fjordvik Rør', '--navn' => 'Kari', '--epost' => 'Kari@fjordvik.example', '--no-interaction' => true]);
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
        $this->artisan('kundevink:konto', ['--navn' => 'Kari', '--no-interaction' => true])
            ->expectsOutputToContain('Mangler --bedrift.')->expectsOutputToContain('Mangler --epost.')->assertFailed();
        $this->assertDatabaseCount('accounts', 0);
    }

    /** The command field in Forge has no terminal, but does not pass --no-interaction either. */
    public function test_the_command_never_asks_without_a_terminal(): void
    {
        $result = Process::path(base_path())->run([PHP_BINARY, 'artisan', 'kundevink:konto', '--navn=Kari']);

        $this->assertSame(1, $result->exitCode());
        $this->assertStringContainsString('Mangler --bedrift.', $result->output());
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
}
