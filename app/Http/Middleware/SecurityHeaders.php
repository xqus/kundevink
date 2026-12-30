<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->add([
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            // Shared pages have a secret in the address, so never pass it on.
            'Referrer-Policy' => 'same-origin',
        ]);
        if (! $request->routeIs('landing')) {
            $response->headers->set('X-Robots-Tag', 'noindex');
        }

        return $response;
    }
}
