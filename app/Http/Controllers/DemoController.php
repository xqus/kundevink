<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** An invented website for trying the tracking script with a site's own code. */
class DemoController extends Controller
{
    public function __invoke(Request $request, ?string $page = null): View|RedirectResponse
    {
        $input = is_string($request->query('nettsted')) ? trim($request->query('nettsted')) : '';
        $id = preg_match('/^[a-z0-9]{12}$|data-(?:site|nettsted)=["\']?([a-z0-9]{12})\b/', $input, $found) ? ($found[1] ?? $found[0]) : null;

        // The whole line of code can be pasted. Keep only the id in the address.
        if ($id !== null && $id !== $input) {
            return redirect()->route('demo', ['nettsted' => $id]);
        }

        return view('demo', ['id' => $id, 'invalid' => $input !== '' && $id === null, 'thanks' => $page === 'takk']);
    }
}
