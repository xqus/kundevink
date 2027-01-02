<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Symfony\Component\HttpFoundation\Response;

/** Keeps the numbers of a closed account out of reach. The owner can still open the settings, to get the code or delete a site. */
class ShowsOpenAccounts
{
    public function handle(Request $request, Closure $next): Response
    {
        $site = $request->route('site');
        if (! $site->account()->firstOrFail()->isClosed()) {
            return $next($request);
        }
        if (! $request->user()->manages($site)) {
            return self::unavailable();
        }

        return $request->routeIs('settings', 'settings.*') ? $next($request) : response()->view('closed', ['site' => $site], 403);
    }

    /** What guests get. It must never say, or hint at, that a payment is missing. */
    public static function unavailable(): HttpResponse
    {
        return response()->view('unavailable', status: 503);
    }
}
