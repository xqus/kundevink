<?php

namespace Tests\Feature;

use App\Help\Library;
use Tests\TestCase;

class HelpTest extends TestCase
{
    public function test_the_front_page_lists_every_section_without_cookies(): void
    {
        $response = $this->get('/hjelp')->assertOk()->assertSee('Søk i hjelpen');

        foreach (app(Library::class)->sections() as $section) {
            $response->assertSee($section['title']);
        }
        $this->assertEmpty($response->headers->getCookies());
    }

    public function test_every_article_opens_and_its_links_and_pictures_exist(): void
    {
        $library = app(Library::class);
        $anchors = [];
        $links = [];

        foreach ($library->order() as $entry) {
            $address = "/hjelp/{$entry['section']}/{$entry['slug']}";
            $response = $this->get($address)->assertOk()->assertSee($entry['title']);
            $this->assertEmpty($response->headers->getCookies(), $address);

            $article = $library->article($entry['section'], $entry['slug']);
            $this->assertNotSame('', $article['summary'], "{$address} mangler sammendrag");
            $anchors[$address] = array_column($article['toc'], 'id');
            preg_match_all('/href="(\/hjelp\/[a-z0-9-]+\/[a-z0-9-]+)(?:#([a-z0-9-]+))?"/', $article['html'], $found, PREG_SET_ORDER);
            foreach ($found as $link) {
                $links[] = [$address, $link[1], $link[2] ?? null];
            }
        }

        foreach ($links as [$from, $to, $anchor]) {
            $this->assertArrayHasKey($to, $anchors, "{$from} lenker til {$to}, som ikke finnes");
            if ($anchor !== null) {
                $this->assertContains($anchor, $anchors[$to], "{$from} lenker til #{$anchor} i {$to}, som ikke finnes");
            }
        }
    }

    public function test_articles_show_only_the_current_names_and_never_the_product_name_in_the_source(): void
    {
        foreach (glob(resource_path('help/*/*/*.md')) as $file) {
            $text = file_get_contents($file);
            $this->assertStringNotContainsString(config('app.name'), $text, "{$file} skal bruke %navn%");
            $this->assertDoesNotMatchRegularExpression('/data-kundevink|data-nettsted|data-hendelse|data-bare|kundevink\(/', $text, "{$file} viser eldre navn i koden");
        }
    }

    public function test_an_article_has_headings_with_ids_for_the_table_of_contents(): void
    {
        $this->get('/hjelp/kom-i-gang/legg-inn-koden')->assertOk()
            ->assertSee('På denne siden')
            ->assertSee('id="2-kopier-kodelinjen"', false)
            ->assertSee('href="#2-kopier-kodelinjen"', false)
            ->assertSee('data-site=&quot;ID&quot;', false);
    }

    public function test_search_finds_articles_and_tells_when_nothing_matches(): void
    {
        $this->get('/hjelp/sok?q=samtykke')->assertOk()->assertSee('Ekomloven og informasjonskapsler');
        $this->get('/hjelp/sok?q=SAMTYKKE+ekomloven')->assertOk()->assertSee('Ekomloven og informasjonskapsler');
        $this->get('/hjelp/sok?q=xyzzy')->assertOk()->assertSee('Ingen artikler har alle ordene');
        $this->get('/hjelp/sok?'.http_build_query(['q' => '<script>alert(1)</script>']))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/hjelp/sok?q[]=a')->assertOk();
    }

    public function test_the_search_index_has_every_article(): void
    {
        $index = $this->getJson('/hjelp/sok.json')->assertOk()->json();

        $this->assertCount(count(app(Library::class)->order()), $index);
        $this->assertSame(['u', 't', 's', 'd', 'h', 'x'], array_keys($index[0]));
    }

    public function test_unknown_addresses_are_not_found_and_a_section_opens_its_first_article(): void
    {
        $this->get('/hjelp/finnes-ikke')->assertNotFound();
        $this->get('/hjelp/kom-i-gang/finnes-ikke')->assertNotFound();
        $this->get('/hjelp/personvern')->assertRedirect('/hjelp/personvern/hva-vi-leser-og-lagrer');
    }
}
