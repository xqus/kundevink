<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\User;
use App\Stats\ActionRules;
use App\Stats\PublicParts;
use App\Support\Invitations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SiteSettingsController extends Controller
{
    public function edit(Site $site): View
    {
        return view('sites.settings.general', ['site' => $site]);
    }

    public function trackingCode(Site $site): View
    {
        return view('sites.settings.tracking-code', ['site' => $site]);
    }

    public function leads(Site $site, ActionRules $rules): View
    {
        return view('sites.settings.leads', [
            'site' => $site,
            'actions' => $rules->automatic($site),
            'marked' => $rules->known($site)->whereNotIn('name', ActionRules::AUTOMATIC),
        ]);
    }

    public function sharing(Site $site): View
    {
        return view('sites.settings.sharing', ['site' => $site, 'clients' => $site->clients()->orderBy('name')->get()]);
    }

    public function publicPage(Site $site): View
    {
        return view('sites.settings.public', ['site' => $site, 'publicParts' => PublicParts::chosen($site)]);
    }

    public function update(Request $request, Site $site): RedirectResponse
    {
        $request->merge(['domain' => Site::normaliseDomain($request->string('domain')->toString())]);
        $site->update($request->validate(SiteController::rules()));

        return back()->with('status', 'Lagret.');
    }

    public function action(Request $request, Site $site, ActionRules $rules): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', Rule::in(ActionRules::AUTOMATIC)], 'is_lead' => 'required|boolean']);
        $rules->set($site, $data['name'], (bool) $data['is_lead']);

        return back()->with('status', 'Lagret. Tallene for de siste '.config('product.retention_days').' dagene er regnet på nytt.');
    }

    public function inviteClient(Request $request, Site $site): RedirectResponse
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:255']);
        $email = mb_strtolower($data['email']);
        $user = User::where('email', $email)->first();

        // Do not reveal or touch people who belong to another account.
        if ($user && ! $this->isOwnClient($user, $site)) {
            throw ValidationException::withMessages(['email' => 'Denne adressen kan ikke inviteres. Den er allerede i bruk i '.config('app.name').'. Bruk en delbar lenke i stedet.']);
        }

        DB::transaction(function () use (&$user, $data, $email, $site, $request): void {
            $user ??= Invitations::create($data['name'], $email);
            $site->clients()->syncWithoutDetaching([$user->id]);
            if ($request->boolean('report')) {
                $site->recipients()->firstOrCreate(['email' => $email], ['name' => $data['name']]);
            }
        });

        $response = back()->with('status', $email.' har fått tilgang til '.$site->name.'.');

        return $user->wasRecentlyCreated || Invitations::isPending($user)
            ? $response->with('invitation_link', Invitations::send($user, $site->account, $site))
            : $response;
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

    /** A link that shows the dashboard to anyone who has it, until it is turned off. */
    public function share(Site $site): RedirectResponse
    {
        if ($site->share_token === null) {
            $site->forceFill(['share_token' => Str::random(40)])->save();
        }

        return redirect()->route('settings.sharing', $site)->with('status', 'Lenken er klar til å deles.');
    }

    public function unshare(Site $site): RedirectResponse
    {
        $site->forceFill(['share_token' => null])->save();

        return redirect()->route('settings.sharing', $site)->with('status', 'Lenken er slått av og virker ikke lenger.');
    }

    public function publish(Request $request, Site $site): RedirectResponse
    {
        $data = $request->validate([
            'is_public' => 'boolean',
            'parts' => 'array',
            'parts.*' => ['string', Rule::in(array_keys(PublicParts::ALL))],
        ]);
        $site->update(['is_public' => $request->boolean('is_public'), 'public_parts' => array_values($data['parts'] ?? [])]);

        return redirect()->route('settings.public', $site)
            ->with('status', $site->is_public ? 'Lagret. Den offentlige siden er åpen for alle.' : 'Lagret. Det finnes ingen offentlig side.');
    }

    public function destroy(Request $request, Site $site): RedirectResponse
    {
        $request->merge(['confirm' => Site::normaliseDomain($request->string('confirm')->toString())]);
        $request->validate(['confirm' => ['required', 'in:'.$site->domain]], ['confirm.*' => 'Skriv '.$site->host.' for å bekrefte.']);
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
