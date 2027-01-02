<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\User;
use App\Tracking\OwnSite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (! Auth::attempt(['email' => mb_strtolower($data['email']), 'password' => $data['password']], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'E-postadressen og passordet passer ikke sammen.']);
        }
        $request->session()->regenerate();
        OwnSite::lead($request, 'Logged in');

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }

    public function showRegister(): View
    {
        abort_unless(config('product.registration'), 404);

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        abort_unless(config('product.registration'), 404);

        $data = $request->validate([
            'company' => 'required|string|max:100',
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users',
            'password' => ['required', 'string', PasswordRule::default()],
        ]);
        $user = DB::transaction(fn () => User::create([
            'account_id' => Account::create(['name' => $data['company']])->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]));
        Auth::login($user);
        $request->session()->regenerate();
        OwnSite::lead($request, 'Created account');

        return redirect()->route('sites.create');
    }

    public function showForgot(): View
    {
        return view('auth.forgot');
    }

    public function sendReset(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email']);
        // An error page would only be shown for addresses that have an account.
        try {
            Password::sendResetLink(['email' => mb_strtolower($data['email'])]);
        } catch (TransportExceptionInterface $exception) {
            report($exception);
        }

        // The same answer either way, so nobody can find out who has an account.
        return back()->with('status', 'Hvis adressen har en konto, har vi sendt en lenke for å velge nytt passord.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->string('email'), 'invitation' => $request->boolean('invitation')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => ['required', 'string', PasswordRule::default()],
        ]);
        $data['email'] = mb_strtolower($data['email']);

        $status = Password::broker($request->boolean('invitation') ? 'invitations' : 'users')->reset($data, function (User $user, string $password) use ($request) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            // This link only goes to the address itself. The first one can also be passed on by whoever invites.
            if (! $request->boolean('invitation')) {
                $user->confirmEmail();
            }
            Auth::login($user);
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['password' => 'Lenken er utløpt eller allerede brukt. Be om en ny lenke.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }
}
