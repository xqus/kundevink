<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class JobWatchTest extends TestCase
{
    private const URL = 'https://pulse.updown.io/abcd/secret';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
        config(['services.updown.pulse_url' => self::URL]);
        Http::preventStrayRequests();
    }

    public function test_updown_is_told_while_the_jobs_are_running(): void
    {
        Http::fake([self::URL => Http::response()]);
        $this->artisan('jobs:check')->assertSuccessful();
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === self::URL && $request->body() === '');
    }

    #[TestWith(['hits:process', 15])]
    #[TestWith(['reports:send', 45])]
    #[TestWith(['stats:maintain', 150])]
    #[TestWith(['search:fetch', 360])]
    public function test_updown_hears_nothing_when_one_job_keeps_failing(string $failing, int $limit): void
    {
        Http::fake([self::URL => Http::response()]);
        $this->finish($failing, 0);
        $this->travel($limit)->minutes();
        $this->finish($failing, 1);
        foreach (array_diff(['hits:process', 'reports:send', 'stats:maintain', 'search:fetch'], [$failing]) as $job) {
            $this->finish($job, 0);
        }
        $this->artisan('jobs:check')->assertSuccessful();

        $this->travel(1)->minutes();
        $this->artisan('jobs:check')->expectsOutput('Scheduled jobs are late: '.$failing)->assertFailed();
        Http::assertSentCount(1);

        $this->finish($failing, 0);
        $this->artisan('jobs:check')->assertSuccessful();
    }

    public function test_nothing_is_called_without_an_address(): void
    {
        Http::fake();
        config(['services.updown.pulse_url' => null]);
        $this->artisan('jobs:check')->assertSuccessful();
        Http::assertNothingSent();
    }

    public function test_the_secret_address_stays_out_of_the_log(): void
    {
        Log::spy();
        Http::fake(fn () => Http::failedConnection('Could not resolve '.self::URL));
        $this->artisan('jobs:check')->assertFailed();
        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message): bool => ! str_contains($message, 'secret'));
    }

    /** Ends the job the way the scheduler does. */
    private function finish(string $job, int $exitCode): void
    {
        $event = collect(app(Schedule::class)->events())->sole(fn (Event $event): bool => str_ends_with($event->command, $job));
        $event->finish(app(), $exitCode);
    }
}
