<?php

namespace App\Http\Middleware;

use App\Support\ViewChoices;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Fills in what the address leaves out with what the user last chose, so that the page and all its links agree. */
class RemembersView
{
    public function handle(Request $request, Closure $next): Response
    {
        $missing = ViewChoices::missing($request->user()->view_choices ?? [], $request->query(), $request->route('site'));
        if (! $request->routeIs('dashboard')) {
            unset($missing['metric']);
        }
        if ($missing) {
            $request->query->add($missing);
            // The browser shows this address, so that a copied one shows others the same.
            $request->attributes->set('full_address', $request->url().'?'.ltrim($request->server('QUERY_STRING').'&'.http_build_query($missing), '&'));
        }

        return $next($request);
    }
}
