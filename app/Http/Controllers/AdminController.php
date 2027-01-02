<?php

namespace App\Http\Controllers;

use App\Mail\InvoicesToMake;
use App\Models\Account;
use App\Models\InvoicePlan;
use App\Reports\InvoiceOverview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Our own overview of the customers: what they pay, and whether they have. */
class AdminController extends Controller
{
    public function index(): View
    {
        $overview = new InvoiceOverview(InvoiceOverview::nextMonth());
        $accounts = Account::with(['invoicePlan', 'sites', 'users'])->orderBy('name')->get();

        return view('admin.index', ['accounts' => $accounts, 'overview' => $overview]);
    }

    /** The next email, as it looks right now. */
    public function invoices(): Response
    {
        return response((new InvoicesToMake(new InvoiceOverview(InvoiceOverview::nextMonth())))->render());
    }

    public function show(Account $account): View
    {
        return view('admin.account', [
            'account' => $account->load(['invoicePlan', 'sites', 'users']),
            'plan' => $account->invoicePlan ?? new InvoicePlan,
            'price' => (new InvoiceOverview(InvoiceOverview::nextMonth()))->monthlyPrice($account),
            'firstMonth' => InvoicePlan::firstMonth($account),
        ]);
    }

    public function update(Request $request, Account $account): RedirectResponse
    {
        $data = $request->validate([
            'state' => ['nullable', Rule::in([InvoicePlan::ON, InvoicePlan::FREE])],
            'next_invoice' => 'nullable|date_format:Y-m',
            'months_per_invoice' => 'required|integer|between:1,12',
            'agreed_price' => 'nullable|integer|between:0,1000000',
            'agreed_through' => 'nullable|date_format:Y-m',
            'agreed_sites' => 'nullable|integer|between:1,10000',
        ], ['date_format' => 'Skriv måneden som 2027-03.'], [
            'months_per_invoice' => 'måneder per faktura', 'agreed_price' => 'avtalt pris', 'agreed_sites' => 'antall nettsteder',
        ]);
        $details = InvoicePlan::validDetails($request);

        $plan = $account->invoicePlan ?? $account->invoicePlan()->make()->setRelation('account', $account);
        $wasOn = $plan->isOn();
        $plan->choose($data['state'] ?? null);
        $plan->fill($details + [
            'months_per_invoice' => $data['months_per_invoice'],
            'agreed_price' => $data['agreed_price'] ?? null,
            // Without a price there is nothing for the end date and the number of sites to limit.
            'agreed_through' => isset($data['agreed_price'], $data['agreed_through']) ? $data['agreed_through'].'-01' : null,
            'agreed_sites' => isset($data['agreed_price']) ? $data['agreed_sites'] ?? null : null,
        ]);
        // When invoicing has just been turned on, an empty field means the first month after the free weeks.
        if ($plan->isOn() && isset($data['next_invoice'])) {
            $month = Carbon::parse($data['next_invoice'].'-01');
            if (! $wasOn || $plan->first_invoice->equalTo($plan->next_invoice)) {
                $plan->first_invoice = $month;
            }
            $plan->next_invoice = $month;
        }
        $plan->save();

        return back()->with('status', 'Lagret.');
    }

    /** Nothing here happens by itself, and the customer gets no email about it. */
    public function payment(Request $request, Account $account): RedirectResponse
    {
        $status = $request->validate(['payment' => 'required|in:paid,unpaid,closed'])['payment'];
        abort_if($status !== 'paid' && $account->isAlwaysFree(), 422);

        $plan = $account->invoicePlan ?? $account->invoicePlan()->make();
        $plan->fill([
            'unpaid_since' => $status === 'paid' ? null : $plan->unpaid_since ?? now(config('product.timezone'))->toDateString(),
            'closed_at' => $status === 'closed' ? $plan->closed_at ?? now() : null,
        ])->save();

        return back()->with('status', match ($status) {
            'paid' => $account->name.' er merket som betalt.',
            'unpaid' => $account->name.' er merket som ikke betalt.',
            'closed' => $account->name.' er stengt.',
        });
    }
}
