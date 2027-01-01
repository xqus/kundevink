<?php

namespace App\Http\Middleware;

use App\Support\Address;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sends links with Norwegian words in the query on to the same page with the English ones, for good. */
class EnglishAddresses
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            // Read from the address itself, because Laravel has turned empty values into null by now.
            parse_str((string) $request->server('QUERY_STRING'), $query);
            $english = Address::query($query);
            if ($english !== $query) {
                return redirect($request->url().'?'.http_build_query($english), 301);
            }
        }

        return $next($request);
    }
}
