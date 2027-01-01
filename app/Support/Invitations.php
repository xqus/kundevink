<?php

namespace App\Support;

use App\Models\Account;
use App\Models\Site;
use App\Models\User;
use App\Notifications\SetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

class Invitations
{
    public static function create(string $name, string $email, ?int $accountId = null): User
    {
        return User::create([
            'account_id' => $accountId,
            'name' => $name,
            'email' => $email,
            'password' => Str::random(60),
        ]);
    }

    /** Sends a link where the person chooses a password, and returns it so it can also be passed on by hand. */
    public static function send(User $user, Account $invitedBy, ?Site $site = null): string
    {
        $token = Password::broker('invitations')->createToken($user);

        // The invitation is still useful when the mail server is down.
        try {
            $user->notify(new SetPassword($token, $invitedBy, $site));
        } catch (Throwable $exception) {
            report($exception);
        }

        return self::link($user, $token);
    }

    public static function link(User $user, string $token): string
    {
        return route('password.reset', ['token' => $token, 'email' => $user->email, 'invitation' => 1]);
    }

    /** True until the person has used the invitation to choose a password. */
    public static function isPending(User $user): bool
    {
        return DB::table('invitation_tokens')->where('email', $user->email)->exists();
    }
}
