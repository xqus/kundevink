<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\SiteInvitation;
use App\Models\User;
use App\Stats\ActionRules;
use App\Stats\PublicParts;
use App\Support\Invitations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        return view('sites.settings.sharing', ['site' => $site, 'clients' => $site->clients()->orderBy('name')->get(), 'invitations' => $site->invitations()->orderBy('name')->get()]);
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

    /** The answer is the same whether or not the address already has a user, so that nobody can find out here. */
    public function inviteClient(Request $request, Site $site): RedirectResponse
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:255']);
        $email = mb_strtolower($data['email']);

        // These two are already shown to the one who invites.
        if ($site->account->users()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'Denne personen er kollega hos dere, og ser nettstedet fra før.']);
        }
        if ($client = $site->clients()->where('email', $email)->first()) {
            // Invited before invitations had to be accepted, and has not chosen a password yet.
            if (Invitations::isPending($client)) {
                Invitations::send($client, $site->account, $site);

                return back()->with('status', 'Vi har sendt en ny lenke til '.$email.'.');
            }
            throw ValidationException::withMessages(['email' => 'Denne personen har allerede tilgang.']);
        }

        $invitation = $site->invitations()->firstOrNew(['email' => $email]);
        $invitation->fill(['name' => $data['name'], 'wants_report' => $request->boolean('report')]);

        return $this->sendInvitation($invitation);
    }

    public function resendInvitation(Site $site, int $invitation): RedirectResponse
    {
        return $this->sendInvitation($site->invitations()->findOrFail($invitation));
    }

    public function withdrawInvitation(Site $site, int $invitation): RedirectResponse
    {
        $invitation = $site->invitations()->findOrFail($invitation);
        $invitation->delete();

        return back()->with('status', 'Invitasjonen til '.$invitation->email.' er trukket tilbake.');
    }

    private function sendInvitation(SiteInvitation $invitation): RedirectResponse
    {
        return $invitation->send()
            ? back()->with('status', 'Invitasjonen er sendt til '.$invitation->email.'.')
            : back()->with('warning', 'Invitasjonen er lagret, men e-posten gikk ikke ut. Prøv «Send på nytt» om litt.');
    }

    public function removeClient(Site $site, User $user): RedirectResponse
    {
        abort_unless($site->clients()->whereKey($user->id)->exists(), 404);
        $user->loseAccessTo($site);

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
        $clients->each->deleteIfNothingLeft();

        return redirect()->route('home')->with('status', $site->name.' og alle tallene er slettet.');
    }
}
