<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use App\Support\ErrorReport;
use App\Tracking\HitProcessor;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Sentry\ClientBuilder;
use Sentry\Event;
use Sentry\Laravel\Integration;
use Sentry\Options;
use Sentry\Serializer\PayloadSerializer;
use Sentry\Transport\Result;
use Sentry\Transport\ResultStatus;
use Sentry\Transport\TransportInterface;
use Tests\TestCase;

/** Reads what would have been sent to Sentry, as text, and looks for what we have promised is never there. */
class ErrorReportTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.2 Mobile/15E148 Safari/604.1';

    /** @var list<string> */
    private array $sent = [];

    public function createApplication(): Application
    {
        $this->dsn('https://key@o1.ingest.de.sentry.io/1');
        $app = require Application::inferBasePath().'/bootstrap/app.php';
        $this->traitsUsedByTest = class_uses_recursive(static::class);
        $app->afterResolving(ClientBuilder::class, fn (ClientBuilder $builder) => $builder->setTransport($this->transport()));
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function tearDown(): void
    {
        $this->dsn('');
        parent::tearDown();
    }

    public function test_a_failed_hit_says_nothing_about_the_visitor(): void
    {
        $site = Site::factory()->create();
        DB::statement('create temporary table incoming_hits (id int)');

        $this->call('POST', '/h', server: [
            'REMOTE_ADDR' => '203.0.113.77', 'HTTP_USER_AGENT' => self::BROWSER, 'HTTP_X_FORWARDED_FOR' => '203.0.113.77',
            'HTTP_REFERER' => 'https://www.eksempel-rorlegger.example/hemmelig-side',
        ], content: json_encode(['n' => $site->public_id, 'k' => 'visning', 'u' => "https://{$site->domain}/hemmelig-side?utm_source=nyhetsbrev", 't' => 'Hemmelig tittel']))
            ->assertServerError();

        $report = $this->report();
        $this->assertStringContainsString('insert into `incoming_hits`', $report);
        $this->assertStringContainsString('SQLSTATE[42S22]', $report);
        $this->assertClean(['203.0.113', 'Mozilla', 'iPhone', 'hemmelig-side', 'Hemmelig tittel', 'nyhetsbrev', $site->public_id]);
    }

    public function test_a_failed_login_says_nothing_about_the_user(): void
    {
        DB::statement('create temporary table users (id int)');

        $this->from('/login')->withServerVariables(['REMOTE_ADDR' => '203.0.113.77'])
            ->post('/login?hint=kari', ['email' => 'kari@example.com', 'password' => 'a-secret-password'])->assertServerError();

        $this->assertStringContainsString('"url":"'.config('app.url').'/login"', $this->report());
        $this->assertClean(['kari', 'a-secret-password', '203.0.113']);
    }

    public function test_a_timed_page_does_not_give_away_a_secret_link_or_who_is_signed_in(): void
    {
        $site = Site::factory()->create();
        $site->forceFill(['share_token' => $token = str_repeat('aB3dEfGh', 5)])->save();
        $user = User::factory()->create(['name' => 'Kari Nordmann', 'email' => 'kari@example.com'])->fresh();

        $this->actingAs($user)->get("/shared/{$token}?period=7d&filter[page]=/hemmelig-side")->assertOk();

        $report = $this->report();
        $this->assertStringContainsString('/shared/{token}', $report);
        $this->assertStringContainsString('db.sql.query', $report);
        $this->assertClean([$token, 'hemmelig-side', 'kari@example.com', 'Kari Nordmann', '127.0.0.1']);
    }

    public function test_an_error_on_a_shared_page_does_not_give_away_the_link(): void
    {
        $site = Site::factory()->create();
        $site->forceFill(['share_token' => $token = str_repeat('aB3dEfGh', 5)])->save();
        DB::statement('create temporary table visits (id int)');

        $this->get("/shared/{$token}?filter[page]=/hemmelig-side")->assertServerError();

        $this->assertStringContainsString('SQLSTATE', $this->report());
        $this->assertClean([$token, 'hemmelig-side']);
    }

    public function test_hits_are_never_timed(): void
    {
        $site = Site::factory()->create();

        $this->call('POST', '/h', server: ['HTTP_USER_AGENT' => self::BROWSER],
            content: json_encode(['n' => $site->public_id, 'k' => 'visning', 'u' => "https://{$site->domain}/"]))->assertNoContent();

        $this->assertSame([], $this->sent);
    }

    public function test_a_log_line_about_a_hit_does_not_hold_what_was_in_it(): void
    {
        config(['logging.default' => 'sentry_logs']);
        $site = Site::factory()->create();
        $this->call('POST', '/h', server: ['HTTP_USER_AGENT' => self::BROWSER],
            content: json_encode(['n' => $site->public_id, 'k' => 'visning', 'u' => "https://{$site->domain}/hemmelig-side"]))->assertNoContent();
        $visitor = json_decode(DB::table('incoming_hits')->value('payload'), true)['visitor'];
        DB::statement('create temporary table visits (id int)');

        app(HitProcessor::class)->drain();
        Integration::flushEvents();

        $this->assertStringContainsString('A hit could not be processed', $this->report());
        $this->assertClean(['hemmelig-side', $visitor]);
    }

    public function test_a_log_line_does_not_say_who_was_signed_in(): void
    {
        config(['logging.default' => 'sentry_logs']);

        Log::error('Could not write to kari@example.com', ['userId' => 987654, 'from' => '203.0.113.77']);
        Integration::flushEvents();

        $this->assertStringContainsString('Could not write to [email]', $this->report());
        $this->assertClean(['987654', 'kari', '203.0.113']);
    }

    #[DataProvider('messages')]
    public function test_messages_are_cleaned(string $message, string $expected): void
    {
        $this->assertSame($expected, ErrorReport::clean($message));
    }

    public static function messages(): array
    {
        return [
            'duplicate value' => ["SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry 'Kari' for key 'users.name'", 'SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '],
            'values without quotes' => ['SQLSTATE[HY000] [2002] Connection refused (Connection: mysql, SQL: select * from users where name = Kari)', 'SQLSTATE[HY000] [2002] Connection refused '],
            'refused recipient' => ['Expected 250 but got "550 <kari.nordmann+x@example.co.uk> rejected"', 'Expected 250 but got "550 <[email]> rejected"'],
            'IPv6' => ['From 2001:db8::8a2e:370:7334 and 2001:db8:0:0:0:0:0:1', 'From [ip] and [ip]'],
            'browser' => ['Agent '.self::BROWSER, 'Agent [browser]'],
            'ordinary code is left alone' => ['Call to App\Models\Site::owner() at 10:20:30 in Laravel 13.17.2', 'Call to App\Models\Site::owner() at 10:20:30 in Laravel 13.17.2'],
        ];
    }

    public function test_only_an_address_in_the_eu_is_used(): void
    {
        $this->assertSame('https://key@o1.ingest.de.sentry.io/1', ErrorReport::europeanDsn('https://key@o1.ingest.de.sentry.io/1'));
        $this->assertNull(ErrorReport::europeanDsn('https://key@o1.ingest.us.sentry.io/1'));
        $this->assertNull(ErrorReport::europeanDsn('https://key@o1.ingest.sentry.io/de.sentry.io'));
        $this->assertNull(ErrorReport::europeanDsn(null));
    }

    #[DataProvider('mistypedAddresses')]
    public function test_a_mistyped_address_only_turns_the_reports_off(string $dsn): void
    {
        $this->dsn($dsn);
        $config = require config_path('sentry.php');

        $this->assertNull($config['dsn']);
    }

    public static function mistypedAddresses(): array
    {
        return [
            'placeholders' => ['https://key@o[id].ingest.de.sentry.io/[id]'],
            'no project' => ['https://key@o1.ingest.de.sentry.io/'],
            'project that is not a number' => ['https://key@o1.ingest.de.sentry.io/PROJECT'],
            'no key' => ['https://o1.ingest.de.sentry.io/1'],
            'not an address' => ['sentry'],
        ];
    }

    private function report(): string
    {
        return implode("\n", $this->sent);
    }

    private function assertClean(array $private): void
    {
        $this->assertNotEmpty($this->sent);
        foreach ($private as $value) {
            $this->assertStringNotContainsString($value, $this->report());
        }
    }

    private function dsn(string $dsn): void
    {
        putenv("SENTRY_LARAVEL_DSN={$dsn}");
        $_ENV['SENTRY_LARAVEL_DSN'] = $_SERVER['SENTRY_LARAVEL_DSN'] = $dsn;
    }

    private function transport(): TransportInterface
    {
        return new class($this->sent) implements TransportInterface
        {
            public function __construct(private array &$sent) {}

            public function send(Event $event): Result
            {
                // The lines of code around each call are sent, and this file has the private values written in it.
                foreach ($event->getExceptions() as $exception) {
                    foreach (array_reverse($exception->getStacktrace()->getFrames(), true) as $index => $frame) {
                        if (str_contains($frame->getFile(), 'ErrorReportTest')) {
                            $exception->getStacktrace()->removeFrame($index);
                        }
                    }
                }
                $this->sent[] = stripslashes((new PayloadSerializer(new Options))->serialize($event));

                return new Result(ResultStatus::success(), $event);
            }

            public function close(?int $timeout = null): Result
            {
                return new Result(ResultStatus::success());
            }
        };
    }
}
