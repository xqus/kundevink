<?php

namespace App\Http\Controllers;

use App\Models\SiteInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** How the one who is invited answers, either from the link in the email or from the list of sites. */
class SiteInvitationController extends Controller
{
    public function show(Request $request, string $token): Response|RedirectResponse
    {
        if (! $invitation = SiteInvitation::findByToken($token)) {
            return response()->view('invitations.gone', status: 404);
        }
        if (! $request->user() && $this->hasUser($invitation)) {
            redirect()->setIntendedUrl(route('invitation', $token));

            return redirect()->route('login')->with('status', 'Logg inn med '.$invitation->email.' for å svare på invitasjonen.');
        }

        return response()->view('invitations.show', ['invitation' => $invitation, 'token' => $token, 'user' => $request->user()]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        if (! $invitation = SiteInvitation::findByToken($token)) {
            return redirect()->route('invitation', $token);
        }
        $user = $request->user();
        $data = [];
        if (! $user) {
            if ($this->hasUser($invitation)) {
                return redirect()->route('invitation', $token);
            }
            $data = $request->validate(['name' => 'required|string|max:100', 'password' => ['required', 'string', PasswordRule::default()]]);
        } else {
            abort_unless($invitation->isFor($user), 403);
        }

        $user = DB::transaction(function () use ($user, $invitation, $data): User {
            $user ??= User::create(['name' => $data['name'], 'email' => $invitation->email, 'password' => $data['password']]);
            $user->confirmEmail();
            $invitation->accept($user);

            return $user;
        });
        if (! $request->user()) {
            Auth::login($user);
            $request->session()->regenerate();
        }

        return $this->accepted($invitation);
    }

    public function decline(string $token): RedirectResponse|Response
    {
        SiteInvitation::findByToken($token)?->delete();

        return Auth::check() ? redirect()->route('home')->with('status', 'Du har takket nei.') : response()->view('invitations.gone', ['declined' => true]);
    }

    public function acceptFromList(Request $request, int $invitation): RedirectResponse
    {
        $invitation = $this->own($request, $invitation);
        $invitation->accept($request->user());

        return $this->accepted($invitation);
    }

    public function declineFromList(Request $request, int $invitation): RedirectResponse
    {
        $this->own($request, $invitation)->delete();

        return redirect()->route('home')->with('status', 'Du har takket nei.');
    }

    private function accepted(SiteInvitation $invitation): RedirectResponse
    {
        return redirect()->route('dashboard', $invitation->site)->with('status', 'Du har fått tilgang til '.$invitation->site->name.'.');
    }

    private function own(Request $request, int $id): SiteInvitation
    {
        return $request->user()->siteInvitations()->with('site')->findOrFail($id);
    }

    private function hasUser(SiteInvitation $invitation): bool
    {
        return User::where('email', $invitation->email)->exists();
    }
}
