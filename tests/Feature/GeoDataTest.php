<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeoDataTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = storage_path('framework/testing/geo/city.mmdb');
        config(['kundevink.geo_database' => $this->file]);
        File::ensureDirectoryExists(dirname($this->file));
        File::put($this->file, 'forrige måned');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(dirname($this->file));
        parent::tearDown();
    }

    public function test_a_failed_download_keeps_the_old_file_after_trying_the_previous_month(): void
    {
        $this->travelTo('2026-03-31 04:20:00');
        Http::fake(['*' => Http::response('', 404)]);

        $this->artisan('kundevink:stedsdata')->assertFailed();

        Http::assertSentInOrder([
            fn ($request): bool => str_ends_with($request->url(), 'dbip-city-lite-2026-03.mmdb.gz'),
            fn ($request): bool => str_ends_with($request->url(), 'dbip-city-lite-2026-02.mmdb.gz'),
        ]);
        $this->assertSame('forrige måned', File::get($this->file));
    }

    public function test_a_damaged_download_does_not_replace_the_old_file(): void
    {
        Http::fake(['*' => Http::response(gzencode('ikke en database'))]);

        $this->artisan('kundevink:stedsdata')->assertFailed();

        $this->assertSame('forrige måned', File::get($this->file));
        $this->assertSame([$this->file], File::glob(dirname($this->file).'/*'));
    }
}
