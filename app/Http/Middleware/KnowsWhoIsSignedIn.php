<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets the open pages show a way in to people who are signed in. The session is only read, and only when the browser
 * already has one, so these pages still set no cookies and store nothing.
 */
class KnowsWhoIsSignedIn
{
    public function __construct(private readonly SessionManager $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $session = $this->sessions->driver();
        $id = $request->cookies->get($session->getName());
        if (! $id && ! $request->cookies->has(Auth::guard()->getRecallerName())) {
            return $next($request);
        }

        $session->setId($id);
        $session->start();
        $response = $next($request);
        if (Auth::check()) {
            // Nobody should meet this page after signing out.
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
