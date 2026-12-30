<?php

namespace App\Http\Controllers;

use App\Models\ReportRecipient;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Pages reached from the Monday email. The token belongs to one recipient and one site. */
class SharedController extends Controller
{
    public function dashboard(Request $request, string $token): View
    {
        $site = $this->active($token)->site;

        return view('dashboard.show', DashboardController::data($request, $site) + [
            'shared' => true,
            'savedViews' => collect(),
            'detailsUrl' => fn (string $dimension) => route('shared.details', ['token' => $token, 'dimension' => $dimension] + DashboardController::viewQuery($request)),
        ]);
    }

    public function details(Request $request, string $token, string $dimension): View
    {
        $site = $this->active($token)->site;

        return view('dashboard.details', DashboardController::detailData($request, $site, $dimension) + [
            'shared' => true,
            'backUrl' => route('shared', ['token' => $token] + DashboardController::viewQuery($request)),
        ]);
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
    private function active(string $token): ReportRecipient
    {
        $recipient = $this->recipient($token);
        abort_if($recipient->unsubscribed_at !== null, 404);

        return $recipient;
    }
}
