<?php

namespace App\Http\Middleware;

use App\Help\Library;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The clients of an agency with white label come to the help with ?reader=client, and should not meet our prices there.
 * The help sets no cookies, so the mark follows from page to page in the links. App\Help\Library leaves the article out.
 */
class HelpForClients
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (! Library::forClients() || ! $response->isOk()) {
            return $response;
        }

        if ($response instanceof JsonResponse) {
            return $response->setData(array_map(fn (array $entry): array => ['u' => $entry['u'].'?reader=client'] + $entry, $response->getData(true)));
        }

        // Links to our prices and to our front page, which has them too, become plain text.
        $host = preg_quote($request->getSchemeAndHttpHost(), '~');
        $html = preg_replace('~<a href="(?:'.$host.')?/(?:help/getting-started/pricing|#)[^"]*"[^>]*>(.*?)</a>~s', '$1', (string) $response->getContent());
        $html = preg_replace('~((?:href|data-help-search)="(?:'.$host.')?/(?:help|privacy|terms|data-processing-agreement)(?:/[a-z0-9./-]*)?)(#[^"]*)?"~', '$1?reader=client$2"', $html);
        $html = preg_replace('~(<form class="help-(?:search|big)"[^>]*>)~', '$1<input type="hidden" name="reader" value="client">', $html);
        $response->setContent($html);
        // One address per page for search engines: the canonical link must stay without the mark.
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
