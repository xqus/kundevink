<?php

namespace Tests\Feature;

use App\Help\Library;
use App\Tracking\VisitorHash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HelpTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_front_page_lists_every_section_without_cookies(): void
    {
        $response = $this->get('/help')->assertOk()->assertSee('Søk i hjelpen');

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
            $address = "/help/{$entry['section']}/{$entry['slug']}";
            $response = $this->get($address)->assertOk()->assertSee($entry['title']);
            $this->assertEmpty($response->headers->getCookies(), $address);

            $article = $library->article($entry['section'], $entry['slug']);
            $this->assertNotSame('', $article['summary'], "{$address} mangler sammendrag");
            $anchors[$address] = array_column($article['toc'], 'id');
            preg_match_all('/href="(\/help\/[a-z0-9-]+\/[a-z0-9-]+)(?:#([a-z0-9-]+))?"/', $article['html'], $found, PREG_SET_ORDER);
            foreach ($found as $link) {
                $links[] = [$address, $link[1], $link[2] ?? null];
            }
        }

        foreach ($links as [$from, $to, $anchor]) {
            $this->assertArrayHasKey($to, $anchors, "{$from} links to {$to}, which does not exist");
            if ($anchor !== null) {
                $this->assertContains($anchor, $anchors[$to], "{$from} links to #{$anchor} in {$to}, which does not exist");
            }
        }
    }

    public function test_articles_show_only_the_current_names_and_never_the_product_name_in_the_source(): void
    {
        foreach (glob(resource_path('help/*/*/*.md')) as $file) {
            $text = file_get_contents($file);
            $this->assertStringNotContainsString(config('app.name'), $text, "{$file} should use %name%");
            $this->assertDoesNotMatchRegularExpression('/^##+ (?!.* \{#[a-z0-9-]+\}$).*$/m', $text, "{$file} has a heading without an English anchor");
            $this->assertDoesNotMatchRegularExpression('/data-kundevink|data-nettsted|data-hendelse|data-bare|kundevink\(/', $text, "{$file} shows older names in code");
        }
    }

    public function test_the_visitor_code_in_the_help_is_what_the_code_makes(): void
    {
        $text = file_get_contents(resource_path('help/nb/counting-visits/visitor-code.md'));
        $this->assertSame(1, preg_match("/salt = '([0-9a-f]{64})'/", $text, $salt));
        $this->assertSame(1, preg_match("/agent = '([^']+)'/", $text, $agent));
        DB::table('daily_salts')->insert(['day' => '2026-06-01', 'salt' => $salt[1]]);

        foreach ([[42, '203.0.113.77'], [42, '198.51.100.20'], [43, '203.0.113.77']] as [$site, $ip]) {
            $this->assertStringContainsString(VisitorHash::make($site, '2026-06-01', $ip, $agent[1]), $text);
        }
    }

    public function test_an_article_has_headings_with_ids_for_the_table_of_contents(): void
    {
        $this->get('/help/getting-started/install')->assertOk()
            ->assertSee('På denne siden')
            ->assertSee('id="copy-the-code"', false)
            ->assertSee('href="#copy-the-code"', false)
            ->assertDontSee('{#')
            ->assertSee('data-site=&quot;ID&quot;', false);
    }

    public function test_search_finds_articles_and_tells_when_nothing_matches(): void
    {
        $this->get('/help/search?q=samtykke')->assertOk()->assertSee('Ekomloven og informasjonskapsler');
        $this->get('/help/search?q=SAMTYKKE+ekomloven')->assertOk()->assertSee('Ekomloven og informasjonskapsler');
        $this->get('/help/search?q=xyzzy')->assertOk()->assertSee('Ingen artikler har alle ordene');
        $this->get('/help/search?'.http_build_query(['q' => '<script>alert(1)</script>']))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/help/search?q[]=a')->assertOk();
    }

    public function test_the_search_index_has_every_article(): void
    {
        $index = $this->getJson('/help/search.json')->assertOk()->json();

        $this->assertCount(count(app(Library::class)->order()) + 3, $index);
        $this->assertContains('/data-processing-agreement', array_column($index, 'u'));
        $this->assertSame(['u', 't', 's', 'd', 'h', 'x'], array_keys($index[0]));
    }

    public function test_the_terms_and_privacy_pages_are_in_the_help_menu_and_keep_their_addresses(): void
    {
        $anchors = [
            '/privacy' => ['google', 'waiting-list', 'customers'],
            '/terms' => ['parties'],
            '/data-processing-agreement' => ['processing', 'subprocessors', 'security'],
        ];
        foreach ($anchors as $address => $ids) {
            $page = $this->get($address)->assertOk()
                ->assertSee('På denne siden')
                ->assertSee('href="'.url($address).'"  aria-current="page"', false)
                ->assertSee('<link rel="canonical" href="'.canonical($address).'">', false);
            $this->assertEmpty($page->headers->getCookies(), $address);
            foreach ($ids as $id) {
                $page->assertSee('id="'.$id.'"', false)->assertSee('href="#'.$id.'"', false);
            }
            $this->get('/help/privacy/consent')->assertSee('href="'.url($address).'"', false);
        }

        foreach (glob(resource_path('views/legal/*.blade.php')) as $file) {
            $this->assertDoesNotMatchRegularExpression('/<h[23]>/', file_get_contents($file), "{$file} has a heading without an English id");
        }
        $this->get('/help/search?q=underleverandører')->assertOk()->assertSee('href="/data-processing-agreement"', false);
    }

    public function test_clients_of_an_agency_with_white_label_do_not_meet_our_prices(): void
    {
        $this->get('/help')->assertSee('/help/getting-started/pricing', false);

        // Every page the client can reach by following links, starting where the white label footer points.
        $waiting = ['/help?reader=client', '/privacy?reader=client', '/terms?reader=client'];
        $seen = [];
        while ($address = array_shift($waiting)) {
            $seen[] = $address;
            $page = $this->get($address)->assertOk()->assertHeader('X-Robots-Tag', 'noindex')
                ->assertDontSee('getting-started/pricing', false)->assertDontSee('href="/#', false)->assertDontSee('#pricing', false)->assertDontSee('href="'.route('landing').'"', false);
            preg_match_all('/href="(?:'.preg_quote(url(''), '/').')?(\/(?:help|privacy|terms|data-processing-agreement)[^"#]*)/', $page->getContent(), $links);
            foreach (array_unique($links[1]) as $link) {
                $this->assertStringContainsString('?reader=client', $link, "{$address} links to {$link}");
                if (! in_array($link, [...$seen, ...$waiting], true)) {
                    $waiting[] = $link;
                }
            }
        }
        $this->assertGreaterThan(count(app(Library::class)->order()), count($seen));

        $this->get('/help/getting-started/pricing?reader=client')->assertNotFound();
        $this->get('/help/search?q=whitelabel&reader=client')->assertOk()->assertSee('name="reader" value="client"', false)->assertDontSee('getting-started/pricing', false);
        $found = array_column($this->getJson('/help/search.json?reader=client')->assertOk()->json(), 'u');
        $this->assertContains('/help/getting-started/install?reader=client', $found);
        $this->assertNotContains('/help/getting-started/pricing?reader=client', $found);
    }

    public function test_unknown_addresses_are_not_found_and_a_section_lists_its_articles(): void
    {
        $this->get('/help/finnes-ikke')->assertNotFound();
        $this->get('/help/getting-started/finnes-ikke')->assertNotFound();
        $this->get('/help/privacy')->assertOk()->assertSee('/help/privacy/consent')->assertSee('Hva et gyldig samtykke er');
    }

    public function test_search_engines_get_one_address_per_page_on_the_main_host(): void
    {
        config(['app.url' => 'https://eksempel.test']);

        $this->get('/help/privacy/consent?kilde=x')
            ->assertSee('<link rel="canonical" href="https://eksempel.test/help/privacy/consent">', false)
            ->assertSee('<title>Samtykke til informasjonskapsler: hva er et gyldig samtykke? · '.config('app.name').'</title>', false)
            ->assertSee('{"@context":"https://schema.org","@type":"BreadcrumbList"', false)
            ->assertSee('property="og:image" content="https://eksempel.test/images/share.png"', false)
            ->assertDontSee('noindex');
        $this->assertFileExists(public_path('images/share.png'));

        $this->get('/help')->assertSee('<link rel="canonical" href="https://eksempel.test/help">', false)->assertSee('{"@context":"https://schema.org","@type":"WebSite"', false);
        $this->get('/')->assertSee('<link rel="canonical" href="https://eksempel.test">', false);
        $this->get('/help/search?q=samtykke')->assertSee('noindex')->assertDontSee('rel="canonical"', false);
    }

    public function test_the_sitemap_lists_every_article_and_section(): void
    {
        config(['app.url' => 'https://eksempel.test', 'product.provider.name' => null]);

        $sitemap = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8')->assertCookieMissing(config('session.cookie'));
        $addresses = simplexml_load_string($sitemap->getContent())->url;

        $this->assertCount(2 + count(app(Library::class)->sections()) + count(app(Library::class)->order()) + 1, $addresses);
        $sitemap->assertSee('<loc>https://eksempel.test/help/counting-visits/bots</loc>', false)->assertSee('<loc>https://eksempel.test/help/counting-visits</loc>', false)->assertDontSee('/help/search');
    }

    public function test_the_first_norwegian_addresses_are_sent_on_for_good(): void
    {
        $this->get('/hjelp')->assertRedirect('/help')->assertStatus(301);
        $this->get('/hjelp/personvern')->assertRedirect('/help/privacy')->assertStatus(301);
        $this->get('/hjelp/personvern/samtykke')->assertRedirect('/help/privacy/consent')->assertStatus(301);
        $this->get('/hjelp/sok?q=samtykke')->assertRedirect('/help/search?q=samtykke')->assertStatus(301);
        $this->get('/hjelp/finnes-ikke')->assertNotFound();

        foreach (require resource_path('help/redirects.php') as $old => $new) {
            $this->get('/help/'.$new)->assertOk();
        }
    }
}
