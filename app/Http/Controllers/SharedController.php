<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ShowsOpenAccounts;
use App\Models\ReportRecipient;
use App\Models\Site;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Pages that open without signing in. The token belongs to a recipient of the Monday email, or to a link the owner shares. */
class SharedController extends Controller
{
    public function dashboard(Request $request, string $token): View
    {
        $site = $this->site($token);

        return view('dashboard.show', DashboardController::data($request, $site) + [
            'shared' => true,
            'savedViews' => collect(),
            'detailsUrl' => fn (string $dimension, ?string $key = null) => route('shared.details', ['token' => $token, 'dimension' => $dimension, 'key' => $key] + DashboardController::viewQuery($request)),
            'termsUrl' => route('shared.search-terms', ['token' => $token] + DashboardController::viewQuery($request)),
        ]);
    }

    public function searchTerms(Request $request, string $token): View
    {
        return DashboardController::termList($request, $this->site($token), fn (array $query) => route('shared', ['token' => $token] + $query), shared: true);
    }

    public function details(Request $request, string $token, string $dimension): View
    {
        return DashboardController::list($request, $this->site($token), $dimension, fn (array $query) => route('shared', ['token' => $token] + $query), shared: true);
    }

    public function filterValues(Request $request, string $token): JsonResponse
    {
        return DashboardController::suggestions($request, $this->site($token));
    }

    public function confirmUnsubscribe(string $token): View
    {
        return view('unsubscribe', ['recipient' => $this->recipient($token)]);
    }

    public function unsubscribe(Request $request, string $token): View|Response
    {
        $recipient = $this->recipient($token);
        $recipient->update(['unsubscribed_at' => $recipient->unsubscribed_at ?? now()]);

        return $request->has('List-Unsubscribe') ? response()->noContent() : view('unsubscribe', ['recipient' => $recipient]);
    }

    private function recipient(string $token): ReportRecipient
    {
        return ReportRecipient::with('site.account')->where('token', $token)->firstOrFail();
    }

    /** Unsubscribing also closes the link to the numbers. */
    private function site(string $token): Site
    {
        if (! $site = Site::with('account')->where('share_token', $token)->first()) {
            $recipient = $this->recipient($token);
            abort_if($recipient->unsubscribed_at !== null, 404);
            $site = $recipient->site;
        }
        if ($site->account->isClosed()) {
            throw new HttpResponseException(ShowsOpenAccounts::unavailable());
        }

        return $site;
    }
}
