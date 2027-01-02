<?php

namespace App\Http\Controllers;

use App\Help\Library;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** The help section, open to everyone. It sets no cookies. */
class HelpController extends Controller
{
    public function __construct(private readonly Library $library) {}

    public function index(): View
    {
        return view('help.index', ['sections' => $this->library->sections(), 'library' => $this->library]);
    }

    public function section(string $section): View
    {
        $sections = $this->library->sections();
        abort_unless(isset($sections[$section]), 404);

        return view('help.section', ['sections' => $sections, 'slug' => $section, 'section' => $sections[$section]]);
    }

    public function article(string $section, string $article): View
    {
        abort_unless($this->library->has($section, $article), 404);

        $order = $this->library->order();
        $at = array_search([$section, $article], array_map(fn (array $entry): array => [$entry['section'], $entry['slug']], $order), true);
        abort_if($at === false, 404);

        return view('help.article', [
            'sections' => $this->library->sections(),
            'article' => $this->library->article($section, $article),
            'previous' => $order[$at - 1] ?? null,
            'next' => $order[$at + 1] ?? null,
        ]);
    }

    /** The privacy page, the terms and the data processing agreement. */
    public function document(string $document): View
    {
        abort_unless(isset($this->library->documents()[$document]), 404);

        return view('help.document', ['sections' => $this->library->sections(), 'slug' => $document, 'document' => $this->library->document($document)]);
    }

    public function search(Request $request): View
    {
        $query = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';

        return view('help.search', ['sections' => $this->library->sections(), 'query' => $query, 'results' => $this->library->search($query)]);
    }

    public function searchIndex(): JsonResponse
    {
        return response()->json($this->library->searchIndex())->header('Cache-Control', 'public, max-age=300');
    }

    /** Sends an address from before the help section got English addresses on to the new one, for good. */
    public function moved(Request $request, string $path = ''): RedirectResponse
    {
        $path = trim($path, '/');
        $moved = require resource_path('help/redirects.php');
        abort_unless($path === '' || isset($moved[$path]), 404);

        $query = $path === 'sok' && is_string($request->query('q')) ? '?'.http_build_query(['q' => $request->query('q')]) : '';

        return redirect(rtrim('/help/'.($moved[$path] ?? ''), '/').$query, 301);
    }

    /** Every public page worth finding, for search engines. */
    public function sitemap(): Response
    {
        $addresses = [route('landing'), route('help')];
        foreach ($this->library->sections() as $slug => $section) {
            $addresses[] = route('help.section', $slug);
            foreach ($section['articles'] as $article) {
                $addresses[] = route('help.article', [$slug, $article['slug']]);
            }
        }
        foreach ($this->library->documents() as $document) {
            $addresses[] = route($document['route']);
        }

        return response()->view('help.sitemap', ['addresses' => array_map(canonical(...), $addresses)])->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
