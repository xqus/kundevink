<?php

namespace App\Help;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The help section. Addresses are in English in every language, so that /help/privacy/consent can be the
 * same article in Norwegian and, later, under /en/help/privacy/consent in English. Each language has a folder in resources/help. Sections and their order
 * are in {language}/index.php, and each article is a Markdown file in {language}/{section}/{article}.md.
 * Drawings are shared by all languages.
 *
 * In an article:
 *   %name%                                   the product name
 *   %host%                                the host the product runs on
 *   %contact%                                our email address
 *   %days%                                  days before single visits are deleted
 *   %price-site%, %price-extra-site%, %price-white-label%, %free-visitors%   from `prices` in config/product.php
 *   %price:10%, %price:10+white-label%       what an account with 10 sites pays a month
 *   [tekst](help:section/article#del)        a link to another article
 *   ![Beskrivelse](image:dashboard "Tekst")  a screenshot from public/images/help
 *   ![Beskrivelse](drawing:visit-code)       a drawing from resources/help/art
 *   > **Merk:** …                            a highlighted note
 *   ## Overskrift {#anchor}                  a heading, with its English address within the page
 *
 * Above the text, `title` is the heading and the name in the menu, `summary` is the lead and the
 * description search engines show, and `search` (optional) is the page title in the words people search for.
 */
class Library
{
    /** Articles left out for the clients of an agency with white label. See App\Http\Middleware\HelpForClients. */
    private const NOT_FOR_CLIENTS = ['getting-started/pricing'];

    /** @var array<string, array{title: string, summary: string, art: string, articles: list<string>}> */
    private array $sections;

    public function __construct(private readonly string $root)
    {
        $this->sections = require $root.'/index.php';
    }

    /** @return array<string, array{title: string, summary: string, art: string, articles: list<array{slug: string, title: string, summary: string}>}> */
    public function sections(): array
    {
        $sections = [];
        foreach ($this->sections as $slug => $section) {
            $shown = array_filter($section['articles'], fn (string $article): bool => ! self::forClients() || ! in_array("{$slug}/{$article}", self::NOT_FOR_CLIENTS, true));
            $section['articles'] = array_map(fn (string $article): array => ['slug' => $article] + $this->head($slug, $article), array_values($shown));
            $sections[$slug] = $section;
        }

        return $sections;
    }

    /** Whether the reader came from a dashboard with an agency's own name on it. */
    public static function forClients(): bool
    {
        return request()->query('reader') === 'client';
    }

    public function has(string $section, string $article): bool
    {
        return in_array($article, $this->sections[$section]['articles'] ?? [], true);
    }

    /**
     * @return array{section: string, slug: string, title: string, summary: string, html: string, toc: list<array{id: string, text: string, level: int}>, text: string}
     */
    public function article(string $section, string $article): array
    {
        $path = $this->path($section, $article);

        $build = function () use ($section, $article, $path): array {
            [$head, $body] = $this->read($path);
            [$html, $toc] = $this->headings($this->render($body));

            return ['section' => $section, 'slug' => $article] + $head + ['html' => $html, 'toc' => $toc, 'text' => self::plain($html)];
        };

        // Each deploy has its own folder, so a new release never reads the old pages.
        return app()->isProduction() ? Cache::rememberForever('help:'.md5($path.filemtime($path)), $build) : $build();
    }

    /** @return list<array{section: string, slug: string, title: string}> Every article in reading order. */
    public function order(): array
    {
        $order = [];
        foreach ($this->sections() as $slug => $section) {
            foreach ($section['articles'] as $article) {
                $order[] = ['section' => $slug, 'slug' => $article['slug'], 'title' => $article['title']];
            }
        }

        return $order;
    }

    /**
     * Our own terms and privacy pages. They have addresses outside /help, and their text is in resources/views/legal.
     *
     * @return array<string, array{route: string, title: string, heading: string, search: string, summary: string}>
     */
    public function documents(): array
    {
        $documents = array_map(fn (array $document): array => array_map($this->fill(...), $document), require $this->root.'/documents.php');

        // The agreements need a company to be made with.
        return config('product.provider.name') ? $documents : array_intersect_key($documents, ['privacy' => true]);
    }

    /**
     * @return array{route: string, title: string, heading: string, search: string, summary: string, html: string, toc: list<array{id: string, text: string, level: int}>, text: string}
     */
    public function document(string $name): array
    {
        [$html, $toc] = $this->headings($this->scrollingTables(view("legal.{$name}")->render()));

        return $this->documents()[$name] + ['html' => $html, 'toc' => $toc, 'text' => self::plain($html)];
    }

    /**
     * What the search in the browser reads.
     *
     * @return list<array{u: string, t: string, s: string, d: string, h: list<array{id: string, text: string}>, x: string}>
     */
    public function searchIndex(): array
    {
        $index = [];
        foreach ($this->order() as $entry) {
            $article = $this->article($entry['section'], $entry['slug']);
            $index[] = [
                'u' => route('help.article', [$entry['section'], $entry['slug']], false),
                't' => $article['title'],
                's' => $this->sections[$entry['section']]['title'],
                'd' => $article['summary'],
                'h' => array_map(fn (array $heading): array => ['id' => $heading['id'], 'text' => $heading['text']], $article['toc']),
                'x' => $article['text'],
            ];
        }
        foreach (array_keys($this->documents()) as $name) {
            $document = $this->document($name);
            $index[] = [
                'u' => route($document['route'], [], false),
                't' => $document['title'],
                's' => 'Vilkår og personvern',
                'd' => $document['summary'],
                'h' => array_map(fn (array $heading): array => ['id' => $heading['id'], 'text' => $heading['text']], $document['toc']),
                'x' => $document['text'],
            ];
        }

        return $index;
    }

    /**
     * The same search without JavaScript. Every word must be found, at the start of a word.
     *
     * @return list<array{u: string, t: string, s: string, d: string}>
     */
    public function search(string $query): array
    {
        $words = array_filter(preg_split('/\s+/', self::fold($query)) ?: []);
        if ($words === []) {
            return [];
        }
        $found = [];
        foreach ($this->searchIndex() as $entry) {
            $title = self::fold($entry['t']);
            $headings = self::fold(implode(' ', array_column($entry['h'], 'text')).' '.$entry['d']);
            $text = self::fold($entry['x']);
            $score = 0;
            foreach ($words as $word) {
                // The word must begin a word: "søk" finds "søkefelt", but not "besøk".
                $pattern = '/(?<![\\p{L}\\p{N}])'.preg_quote($word, '/').'/u';
                $hit = (preg_match($pattern, $title) ? 12 : 0) + (preg_match($pattern, $headings) ? 4 : 0) + min(3, (int) preg_match_all($pattern, $text));
                if ($hit === 0) {
                    continue 2;
                }
                $score += $hit;
            }
            $found[] = [$score, $entry];
        }
        usort($found, fn (array $a, array $b): int => $b[0] <=> $a[0]);

        return array_map(fn (array $row): array => $row[1], array_slice($found, 0, 30));
    }

    /** Lower case, so that "Søk" and "søk" are the same word. */
    public static function fold(string $text): string
    {
        return mb_strtolower(trim($text));
    }

    /** @return array{title: string, summary: string, search: string} */
    private function head(string $section, string $article): array
    {
        return $this->read($this->path($section, $article))[0];
    }

    private function path(string $section, string $article): string
    {
        if (! $this->has($section, $article)) {
            throw new RuntimeException("Unknown help article: {$section}/{$article}");
        }

        return "{$this->root}/{$section}/{$article}.md";
    }

    /** @return array{0: array{title: string, summary: string, search: string}, 1: string} */
    private function read(string $path): array
    {
        if (! preg_match('/\A---\n(.*?)\n---\n(.*)\z/s', str_replace("\r\n", "\n", (string) file_get_contents($path)), $parts)) {
            throw new RuntimeException("Missing title and summary at the top of {$path}");
        }
        $head = ['title' => '', 'summary' => '', 'search' => ''];
        foreach (explode("\n", $parts[1]) as $line) {
            [$key, $value] = array_map('trim', explode(':', $line, 2) + [1 => '']);
            if (array_key_exists($key, $head)) {
                $head[$key] = $this->fill($value);
            }
        }

        $head['search'] = $head['search'] ?: $head['title'];

        return [$head, $parts[2]];
    }

    private function fill(string $text): string
    {
        $prices = config('product.prices');
        $text = preg_replace_callback('/%price:(\d+)(\+white-label)?%/', fn (array $account): string => num(
            $prices['site'] + ((int) $account[1] - 1) * $prices['extra_site'] + (isset($account[2]) ? $prices['white_label'] : 0),
        ), $text);

        return strtr($text, [
            '%name%' => config('app.name'),
            '%host%' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost',
            '%contact%' => (string) config('product.contact_email'),
            '%days%' => (string) config('product.retention_days'),
            '%price-site%' => num($prices['site']),
            '%price-extra-site%' => num($prices['extra_site']),
            '%price-white-label%' => num($prices['white_label']),
            '%free-visitors%' => num($prices['free_visitors']),
        ]);
    }

    private function render(string $markdown): string
    {
        $markdown = preg_replace_callback('/\]\(help:([a-z0-9-]+)\/([a-z0-9-]+)(#[a-z0-9-]+)?\)/', function (array $link): string {
            if (! $this->has($link[1], $link[2])) {
                throw new RuntimeException("Link to a help article that does not exist: {$link[1]}/{$link[2]}");
            }

            return ']('.route('help.article', [$link[1], $link[2]], false).($link[3] ?? '').')';
        }, $this->fill($markdown));

        $html = Str::markdown($markdown);
        $html = preg_replace_callback('/<p><img src="(image|drawing):([a-z0-9-]+)" alt="([^"]*)"(?: title="([^"]*)")? \/><\/p>/', fn (array $image): string => $image[1] === 'image'
            ? $this->screenshot($image[2], $image[3], $image[4] ?? '')
            : $this->drawing($image[2], $image[3], $image[4] ?? ''), $html);
        $html = preg_replace('/<pre><code[^>]*>(.*?)\n?<\/code><\/pre>/s', '<div class="code"><pre tabindex="0">$1</pre><button type="button" class="btn outline" data-copy aria-live="polite">Kopier</button></div>', $html);
        $html = $this->scrollingTables($html);
        $html = preg_replace('/<a href="(https?:\/\/[^"]+)"/', '<a href="$1" rel="noopener"', $html);

        return $html;
    }

    private function scrollingTables(string $html): string
    {
        return str_replace(['<table>', '</table>'], ['<div class="scroll"><table class="list">', '</table></div>'], $html);
    }

    private function screenshot(string $name, string $alt, string $caption): string
    {
        $file = public_path("images/help/{$name}.webp");
        if (! is_file($file)) {
            throw new RuntimeException("Missing screenshot {$name}. Run npm run shots.");
        }
        [$width, $height] = getimagesize($file);

        return sprintf(
            '<figure class="picture"><a href="%1$s"><img src="%1$s" width="%2$d" height="%3$d" loading="lazy" alt="%4$s"></a>%5$s</figure>',
            "/images/help/{$name}.webp?v=".filemtime($file), $width, $height, $alt, $caption === '' ? '' : "<figcaption>{$caption}</figcaption>",
        );
    }

    private function drawing(string $name, string $alt, string $caption): string
    {
        return sprintf('<figure class="drawing">%s%s</figure>', self::art($name, $alt), $caption === '' ? '' : "<figcaption>{$caption}</figcaption>");
    }

    /** A drawing as inline SVG, so that it follows the colours of the page. */
    public static function art(string $name, string $label = ''): string
    {
        $file = resource_path("help/art/{$name}.svg");
        if (! is_file($file)) {
            throw new RuntimeException("Missing drawing {$name}.");
        }
        $accessible = $label === '' ? 'aria-hidden="true"' : 'role="img" aria-label="'.e($label).'"';

        return preg_replace('/<svg /', "<svg {$accessible} ", (string) file_get_contents($file), 1);
    }

    /**
     * Gives every h2 and h3 an id, and returns them as the table of contents.
     *
     * @return array{0: string, 1: list<array{id: string, text: string, level: int}>}
     */
    private function headings(string $html): array
    {
        $toc = [];
        $html = preg_replace_callback('/<h([23])(?: id="([a-z0-9-]+)")?>(.*?)<\/h\1>/s', function (array $heading) use (&$toc): string {
            // "## Overskrift {#anchor}" gives the heading an address that is the same in every language.
            [, $level, $id, $content] = $heading;
            if (preg_match('/^(.*?)\s*\{#([a-z0-9-]+)\}\s*$/s', $content, $parts) === 1) {
                [, $content, $id] = $parts;
            }
            $text = html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5);
            $id = $base = $id ?: Str::slug($text, '-', 'nb') ?: 'section';
            for ($n = 2; in_array($id, array_column($toc, 'id'), true); $n++) {
                $id = "{$base}-{$n}";
            }
            $toc[] = ['id' => $id, 'text' => $text, 'level' => (int) $level];

            return "<h{$level} id=\"{$id}\">{$content}<a class=\"anchor\" href=\"#{$id}\" aria-label=\"Lenke til «".e($text)."»\">#</a></h{$level}>";
        }, $html);

        return [$html, $toc];
    }

    private static function plain(string $html): string
    {
        $html = preg_replace(['/<svg.*?<\/svg>/s', '/<button.*?<\/button>/s', '/<a class="anchor".*?<\/a>/s'], ' ', $html);

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('/<\/(p|li|h[1-6]|td|th|pre|figcaption|div)>/', '$0 ', $html)), ENT_QUOTES | ENT_HTML5)));
    }
}
