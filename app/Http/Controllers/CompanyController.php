<?php

namespace App\Http\Controllers;

use App\Models\InvoicePlan;
use App\Models\User;
use App\Support\Invitations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** What everyone on the account shares: its name, invoice details, white label and colleagues. */
class CompanyController extends Controller
{
    public function edit(Request $request): View
    {
        $account = $request->user()->account;

        return view('company', ['account' => $account, 'users' => $account->users()->orderBy('name')->get()]);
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
        // Sites other companies share with them are theirs to keep, so then only the place on this account goes.
        $user->invitedSites()->detach($user->account->sites()->pluck('id'));
        $user->forceFill(['account_id' => null, 'is_admin' => false])->save();
        $user->deleteIfNothingLeft();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        return back()->with('status', $user->email.' har ikke lenger tilgang.');
    }

    private function deleteLogo(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
