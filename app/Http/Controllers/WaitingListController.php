<?php

namespace App\Http\Controllers;

use App\Mail\WaitingListJoined;
use App\Models\WaitingListEntry;
use App\Support\MailProvider;
use App\Tracking\OwnSite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;

use function Illuminate\Support\defer;

/** The form on the landing page. It has no session, so errors are shown in the answer itself. */
class WaitingListController extends Controller
{
    public function store(Request $request): RedirectResponse|Response
    {
        abort_if(config('product.registration'), 404);
        $done = redirect()->route('waiting-list.thanks', status: 303);

        // A field people cannot see. Programs that fill in everything are told that it went well.
        if ($request->filled('subject')) {
            return $done;
        }

        $validator = Validator::make($request->only('email', 'website'), [
            'email' => 'required|string|email|max:255',
            'website' => 'nullable|string|max:255',
        ], attributes: ['website' => 'nettadressen']);
        if ($validator->fails()) {
            View::share('errors', (new ViewErrorBag)->put('default', $validator->errors()));

            return response()->view('landing', ['typed' => array_filter($request->only('email', 'website'), is_string(...))], 422);
        }

        $data = $validator->validated();
        $entry = WaitingListEntry::firstOrCreate(['email' => mb_strtolower($data['email'])], ['website' => $data['website'] ?? null]);
        // The same answer either way, so nobody can find out who is on the list.
        if ($entry->wasRecentlyCreated) {
            OwnSite::lead($request, 'Joined waiting list', route('landing'));
            $contact = config('product.contact_email');
            if ($contact && ! MailProvider::isMissing()) {
                // After the answer is sent, so that a slow or failing email provider never stands in the way.
                defer(fn () => Mail::to($contact)->send(new WaitingListJoined($entry)));
            }
        }

        return $done;
    }
}
