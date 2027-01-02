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
        $this->assertSame([['path' => '/', 'times' => 1], ['path' => '/demo', 'times' => 2], ['path' => '/', 'times' => 1]], $summary['steps']->all());
        $this->assertCount(1, $summary['leads']);
        $this->assertSame('', Trail::summary(collect())['pages']);
    }

    public function test_what_a_visitor_did_has_an_icon(): void
    {
        $icon = fn (string $name, ?int $goal = null) => Trail::icon((object) ['name' => $name, 'goal_id' => $goal]);

        $this->assertSame(['phone', 'mail', 'form', 'press'], array_map($icon, ['phone', 'email', 'form', 'Spilte film']));
        $this->assertSame('target', $icon('Takkesiden', 7));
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
