<?php

namespace App\Support;

use App\Models\Site;
use App\Models\User;
use App\Notifications\SetPassword;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class Invitations
{
    /** Creates the user and sends a link where they choose a password. */
    public static function send(string $name, string $email, string $invitedBy, ?int $accountId = null, ?Site $site = null): User
    {
        $user = User::create([
            'account_id' => $accountId,
            'name' => $name,
            'email' => $email,
            'password' => Str::random(60),
        ]);
        $user->notify(new SetPassword(Password::broker('invitations')->createToken($user), $invitedBy, $site));

        return $user;
    }
}
