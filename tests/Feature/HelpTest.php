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

    public function test_unknown_addresses_are_not_found_and_a_section_lists_its_articles(): void
    {
        $this->get('/hjelp/finnes-ikke')->assertNotFound();
        $this->get('/hjelp/kom-i-gang/finnes-ikke')->assertNotFound();
        $this->get('/hjelp/personvern')->assertOk()->assertSee('/hjelp/personvern/samtykke')->assertSee('Hva et gyldig samtykke er');
    }

    public function test_search_engines_get_one_address_per_page_on_the_main_host(): void
    {
        config(['app.url' => 'https://eksempel.test']);

        $this->get('/hjelp/personvern/samtykke?kilde=x')
            ->assertSee('<link rel="canonical" href="https://eksempel.test/hjelp/personvern/samtykke">', false)
            ->assertSee('<title>Samtykke til informasjonskapsler: hva er et gyldig samtykke? · '.config('app.name').'</title>', false)
            ->assertSee('{"@context":"https://schema.org","@type":"BreadcrumbList"', false)
            ->assertSee('property="og:image" content="https://eksempel.test/bilder/deling.png"', false)
            ->assertDontSee('noindex');
        $this->assertFileExists(public_path('bilder/deling.png'));

        $this->get('/hjelp')->assertSee('<link rel="canonical" href="https://eksempel.test/hjelp">', false)->assertSee('{"@context":"https://schema.org","@type":"WebSite"', false);
        $this->get('/')->assertSee('<link rel="canonical" href="https://eksempel.test">', false);
        $this->get('/hjelp/sok?q=samtykke')->assertSee('noindex')->assertDontSee('rel="canonical"', false);
    }

    public function test_the_sitemap_lists_every_article_and_section(): void
    {
        config(['app.url' => 'https://eksempel.test', 'kundevink.provider.name' => null]);

        $sitemap = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8')->assertCookieMissing(config('session.cookie'));
        $addresses = simplexml_load_string($sitemap->getContent())->url;

        $this->assertCount(2 + count(app(Library::class)->sections()) + count(app(Library::class)->order()) + 1, $addresses);
        $sitemap->assertSee('<loc>https://eksempel.test/hjelp/telling/roboter</loc>', false)->assertSee('<loc>https://eksempel.test/hjelp/telling</loc>', false)->assertDontSee('/hjelp/sok');
    }
}
