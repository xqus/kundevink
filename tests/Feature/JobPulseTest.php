<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class JobPulseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
        config(['services.updown' => array_map(fn (string $job): string => 'https://pulse.updown.io/'.$job, [
            'scheduler' => 'scheduler', 'hits:process' => 'hits', 'reports:send' => 'reports',
            'stats:maintain' => 'stats', 'search:fetch' => 'search', 'geo:download' => 'geo',
            'invoices:send' => 'invoices',
        ])]);
        Http::preventStrayRequests();
    }

    #[TestWith(['hits:process', 'hits'])]
    #[TestWith(['reports:send', 'reports'])]
    #[TestWith(['stats:maintain', 'stats'])]
    #[TestWith(['search:fetch', 'search'])]
    #[TestWith(['geo:download', 'geo'])]
    #[TestWith(['invoices:send', 'invoices'])]
    public function test_each_job_calls_its_own_check_only_when_it_went_well(string $job, string $check): void
    {
        Http::fake();
        $this->finish($job, 1);
        Http::assertNothingSent();
        $this->finish($job, 0);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://pulse.updown.io/'.$check && $request->body() === '');
    }

    public function test_the_scheduler_has_its_own_check(): void
    {
        Http::fake();
        $event = collect(app(Schedule::class)->events())->sole(fn (Event $event): bool => $event->description === 'scheduler-pulse');
        $event->run(app());
        $this->travel(5)->minutes();
        $event->run(app());
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://pulse.updown.io/scheduler');
    }

    public function test_a_job_that_runs_every_few_seconds_calls_at_most_every_five_minutes(): void
    {
        Http::fake();
        $this->finish('hits:process', 0);
        $this->travel(4)->minutes();
        $this->finish('hits:process', 0);
        Http::assertSentCount(1);
        $this->travel(1)->minutes();
        $this->finish('hits:process', 0);
        Http::assertSentCount(2);
    }

    public function test_a_job_without_an_address_is_not_watched(): void
    {
        Http::fake();
        config(['services.updown.reports:send' => null]);
        $this->finish('reports:send', 0);
        Http::assertNothingSent();
    }

    public function test_the_secret_address_stays_out_of_the_log(): void
    {
        Log::spy();
        Http::fake(fn () => Http::failedConnection('Could not resolve https://pulse.updown.io/reports'));
        $this->finish('reports:send', 0);
        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message): bool => ! str_contains($message, 'pulse.updown.io'));
    }

    /** Ends the job the way the scheduler does. The first one, because the location data is also fetched when it is missing. */
    private function finish(string $job, int $exitCode): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn (Event $event): bool => str_ends_with((string) $event->command, $job));
        $event->finish(app(), $exitCode);
    }
}
