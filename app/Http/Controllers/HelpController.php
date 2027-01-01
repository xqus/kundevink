<?php

namespace App\Http\Controllers;

use App\Help\Library;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The help section, open to everyone. It sets no cookies. */
class HelpController extends Controller
{
    public function __construct(private readonly Library $library) {}

    public function index(): View
    {
        return view('help.index', ['sections' => $this->library->sections(), 'library' => $this->library]);
    }

    public function section(string $section): RedirectResponse
    {
        $first = $this->library->sections()[$section]['articles'][0]['slug'] ?? abort(404);

        return redirect()->route('help.article', [$section, $first]);
    }

    public function article(string $section, string $article): View
    {
        abort_unless($this->library->has($section, $article), 404);

        $order = $this->library->order();
        $at = array_search([$section, $article], array_map(fn (array $entry): array => [$entry['section'], $entry['slug']], $order), true);

        return view('help.article', [
            'sections' => $this->library->sections(),
            'article' => $this->library->article($section, $article),
            'previous' => $order[$at - 1] ?? null,
            'next' => $order[$at + 1] ?? null,
        ]);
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
}
