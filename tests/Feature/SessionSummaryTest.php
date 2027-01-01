<?php

namespace Tests\Feature;

use App\Support\Symbol;
use App\Support\Trail;
use Tests\TestCase;

class SessionSummaryTest extends TestCase
{
    public function test_repeated_views_of_a_page_are_merged(): void
    {
        $view = fn (string $path) => (object) ['kind' => 'pageview', 'path' => $path, 'is_lead' => 0];
        $lead = (object) ['kind' => 'action', 'path' => '/demo', 'is_lead' => 1];
        $summary = Trail::summary(collect([$view('/'), $view('/demo'), $lead, $view('/demo'), $view('/')]));

        $this->assertSame('/ → /demo × 2 → /', $summary['pages']);
        $this->assertCount(1, $summary['leads']);
        $this->assertSame('', Trail::summary(collect())['pages']);
    }

    public function test_unknown_values_get_a_neutral_picture(): void
    {
        $this->assertStringEndsWith('flags/no.svg', Symbol::url('country', 'NO'));
        foreach (['', 'ZZ', '../..'] as $country) {
            $this->assertStringEndsWith('unknown-country.svg', Symbol::url('country', $country));
        }
        $this->assertStringEndsWith('unknown-browser.svg', Symbol::url('browser', 'Samsung Internet'));
        $this->assertStringEndsWith('unknown-system.svg', Symbol::url('system', ''));
    }
}
