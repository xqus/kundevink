<?php

namespace App\Http\Controllers;

use App\Models\InvoicePlan;
use App\Models\User;
use App\Stats\Chart;
use App\Stats\Dimension;
use App\Support\Invitations;
use App\Support\Period;
use App\Support\ViewChoices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        $account = $request->user()->account;

        return view('account', ['account' => $account, 'users' => $account?->users()->orderBy('name')->get() ?? collect()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $account = $request->user()->account;
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'reply_to' => 'nullable|email|max:255',
            // SVG is left out: mail programs do not show it, and it can carry scripts.
            'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:1024|dimensions:max_width=3000,max_height=3000',
        ]);

        $account->name = $data['name'];
        if ($account->hasWhiteLabel()) {
            $account->reply_to = $data['reply_to'] ?? null;
            if ($request->hasFile('logo')) {
                $this->deleteLogo($account->logo_path);
                $account->logo_path = $request->file('logo')->store('logos', 'public');
            }
        }
        $account->save();

        return back()->with('status', 'Lagret.');
    }

    /** Who the invoice goes to. What the account pays is ours to change, in AdminController. */
    public function invoiceDetails(Request $request): RedirectResponse
    {
        $account = $request->user()->account;
        $account->invoicePlan()->updateOrCreate([], InvoicePlan::validDetails($request));

        return back()->with('status', 'Fakturaopplysningene er lagret.');
    }

    public function removeLogo(Request $request): RedirectResponse
    {
        $account = $request->user()->account;
        $this->deleteLogo($account->logo_path);
        $account->update(['logo_path' => null]);

        return back()->with('status', 'Logoen er fjernet.');
    }

    public function invite(Request $request): RedirectResponse
    {
        $data = $request->validate(['invite_name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users']);
        $account = $request->user()->account;
        $user = Invitations::create($data['invite_name'], $data['email'], $account->id);

        return back()->with('status', $user->email.' er invitert.')->with('invitation_link', Invitations::send($user, $account));
    }

    public function removeUser(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->account_id === $request->user()->account_id && ! $user->is($request->user()), 404);
        $user->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        return back()->with('status', $user->email.' har ikke lenger tilgang.');
    }

    public function theme(Request $request): RedirectResponse
    {
        $request->user()->update($request->validate(['theme' => 'required|in:light,dark']));

        return back();
    }

    public function weekdays(Request $request): RedirectResponse
    {
        $request->user()->update($request->validate(['match_weekdays' => 'required|boolean']));

        return back();
    }

    /** Keeps what was just picked on a page with numbers, for next time. */
    public function view(Request $request): Response
    {
        $choices = $request->validate([
            'period' => ['string', Rule::in(array_keys(Period::PRESETS))],
            'from' => 'required_with:to|date_format:Y-m-d',
            'to' => 'required_with:from|date_format:Y-m-d',
            'step' => ['nullable', 'string', Rule::in(array_keys(Period::STEPS))],
            'compare' => ['string', Rule::in(array_keys(Period::COMPARISONS))],
            'metric' => ['string', Rule::in(array_keys(Chart::METRICS))],
            'style' => 'string|in:line,bars',
            'tabs' => 'array|max:50',
            'tabs.*' => ['string', Rule::in(array_merge(...Dimension::PANELS))],
        ]);
        DB::transaction(function () use ($request, $choices) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $user->update(['view_choices' => ViewChoices::merge($user->view_choices ?? [], $choices)]);
        });

        return response()->noContent();
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'string', Password::default()],
        ]);
        $request->user()->update(['password' => $data['password']]);
        DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();

        return back()->with('status', 'Passordet er byttet.');
    }

    private function deleteLogo(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
