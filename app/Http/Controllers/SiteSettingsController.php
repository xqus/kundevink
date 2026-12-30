<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\User;
use App\Stats\ActionRules;
use App\Support\Invitations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SiteSettingsController extends Controller
{
    public function edit(Site $site, ActionRules $rules): View
    {
        return view('sites.settings', [
            'site' => $site,
            'actions' => $rules->known($site),
            'clients' => $site->clients()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Site $site): RedirectResponse
    {
        $request->merge(['domain' => Site::normaliseDomain($request->string('domain')->toString())]);
        $site->update($request->validate(SiteController::rules()));

        return back()->with('status', 'Lagret.');
    }

    public function action(Request $request, Site $site, ActionRules $rules): RedirectResponse
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'is_kundevink' => 'required|boolean']);
        $rules->set($site, $data['name'], (bool) $data['is_kundevink']);

        return back()->with('status', 'Lagret. Tallene for de siste '.config('kundevink.retention_days').' dagene er regnet på nytt.');
    }

    public function inviteClient(Request $request, Site $site): RedirectResponse
    {
        abort_unless($site->account->isAgency(), 404);
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:255']);
        $email = mb_strtolower($data['email']);
        $user = User::where('email', $email)->first();

        // Do not reveal or touch people who belong to another account.
        if ($user && ! $this->isOwnClient($user, $site)) {
            throw ValidationException::withMessages(['email' => 'Denne adressen kan ikke inviteres. Den er allerede i bruk i '.config('app.name').'.']);
        }

        DB::transaction(function () use (&$user, $data, $email, $site, $request) {
            $user ??= Invitations::send($data['name'], $email, $site->account->name, site: $site);
            $site->clients()->syncWithoutDetaching([$user->id]);
            if ($request->boolean('report')) {
                $site->recipients()->firstOrCreate(['email' => $email], ['name' => $data['name']]);
            }
        });

        return back()->with('status', $email.' har fått tilgang til '.$site->name.'.');
    }

    public function removeClient(Site $site, User $user): RedirectResponse
    {
        abort_unless($site->clients()->whereKey($user->id)->exists(), 404);
        $site->clients()->detach($user->id);
        if ($user->account_id === null && ! $user->invitedSites()->exists()) {
            $user->delete();
        }

        return back()->with('status', $user->email.' har ikke lenger tilgang.');
    }

    public function destroy(Request $request, Site $site): RedirectResponse
    {
        $request->validate(['confirm' => ['required', 'in:'.$site->domain]], ['confirm.*' => 'Skriv '.$site->domain.' for å bekrefte.']);
        $clients = $site->clients()->whereNull('account_id')->get();
        $site->delete();
        $clients->reject(fn (User $user) => $user->invitedSites()->exists())->each->delete();

        return redirect()->route('home')->with('status', $site->name.' og alle tallene er slettet.');
    }

    private function isOwnClient(User $user, Site $site): bool
    {
        return $user->account_id === null
            && $user->invitedSites()->where('account_id', $site->account_id)->exists();
    }
}
