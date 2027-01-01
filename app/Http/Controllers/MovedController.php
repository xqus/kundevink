<?php

namespace App\Http\Controllers;

use App\Support\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Sends the Norwegian addresses from before on to the English ones, for good. */
class MovedController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        parse_str((string) $request->server('QUERY_STRING'), $query);
        $query = http_build_query(Address::query($query));

        return redirect('/'.Address::path(trim($request->path(), '/')).($query === '' ? '' : '?'.$query), 301);
    }
}
