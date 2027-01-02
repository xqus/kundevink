<?php

namespace App\Http\Controllers;

use App\Mail\MondayReport;
use App\Models\ReportRecipient;
use App\Models\Site;
use App\Reports\Report;
use App\Stats\SiteStats;
use App\Stats\Tip;
use App\Support\MailProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ReportController extends Controller
{
    public function show(Site $site): View
    {
        return view('reports.show', [
            'site' => $site,
            'recipients' => $site->recipients()->orderBy('email')->get(),
            'subject' => Report::latest($site)->subject(),
            'earlierTips' => $this->earlierTips($site),
        ]);
    }

    /** The email itself, shown in a frame on the page. */
    public function preview(Site $site): Response
    {
        return response((new MondayReport(Report::latest($site)))->render());
    }

    public function update(Request $request, Site $site): RedirectResponse
    {
        $site->update($request->validate(['report_frequency' => 'required|in:weekly,monthly,off']));

        return back()->with('status', 'Lagret.');
    }

    public function test(Request $request, Site $site): RedirectResponse
    {
        if (MailProvider::isMissing()) {
            return back()->with('warning', 'Testen ble ikke sendt. Utsending av e-post er ikke satt opp ennå.');
        }

        try {
            Mail::to($request->user())->send(new MondayReport(Report::latest($site)));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return back()->with('warning', 'Testen ble ikke sendt. Feilen er hos oss, ikke hos deg. Prøv igjen om litt.');
        }

        return back()->with('status', 'Testen er sendt til '.$request->user()->email.'.');
    }

    public function addRecipient(Request $request, Site $site): RedirectResponse
    {
        $data = $request->validate(['name' => 'nullable|string|max:100', 'email' => 'required|email|max:255']);
        $recipient = $site->recipients()->firstOrNew(['email' => mb_strtolower($data['email'])]);

        // Someone who has unsubscribed must not be signed up again by others.
        if ($recipient->unsubscribed_at !== null) {
            return back()->withErrors(['email' => 'Denne mottakeren har meldt seg av.']);
        }
        $recipient->name = $data['name'] ?? null;
        $recipient->save();

        return back()->with('status', $recipient->email.' får neste mandagsmail.');
    }

    public function removeRecipient(Site $site, ReportRecipient $recipient): RedirectResponse
    {
        abort_unless($recipient->site_id === $site->id && $recipient->unsubscribed_at === null, 404);
        $recipient->delete();

        return back()->with('status', $recipient->email.' får ikke flere mandagsmailer.');
    }

    private function earlierTips(Site $site): array
    {
        $monday = $site->today()->startOfWeek(Carbon::MONDAY);
        $stats = new SiteStats($site);
        $tips = [];
        foreach (range(1, 8) as $weeks) {
            $from = $monday->copy()->subWeeks($weeks);
            if ($tip = Tip::fresh($site, $stats, $from, $from->copy()->addDays(6))) {
                $tips['Uke '.$from->isoWeek()] = $tip->text;
            }
        }

        return $tips;
    }
}
