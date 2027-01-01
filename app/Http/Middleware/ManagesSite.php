<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Someone who was invited can look, but only the account that owns the site can change things. */
class ManagesSite
{
    public function handle(Request $request, Closure $next): Response
    {
        $site = $request->route('site');
        abort_unless($site ? $request->user()->manages($site) : $request->user()->account_id !== null, 403);

        return $next($request);
    }
}
