<?php

namespace App\Notifications;

use App\Models\Site;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Used both for forgotten passwords and for invitations. */
class SetPassword extends Notification
{
    public function __construct(private readonly string $token, private readonly ?string $invitedBy = null, private readonly ?Site $site = null) {}

    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        $link = route('password.reset', ['token' => $this->token, 'email' => $user->email] + ($this->invitedBy ? ['invitasjon' => 1] : []));
        $hours = intdiv(config('auth.passwords.'.($this->invitedBy ? 'invitations' : 'users').'.expire'), 60);

        $sender = $this->invitedBy ?? config('app.name');

        $mail = (new MailMessage)->markdown('mail.password', ['sender' => $sender])
            ->from(config('mail.from.address'), $sender)->greeting('Hei!')->salutation('Hilsen '.$sender);

        if ($this->invitedBy) {
            $what = $this->site ? "statistikken for {$this->site->domain}" : 'kontoen deres i '.config('app.name');

            return $mail->subject($this->site ? "Se hvem som tar kontakt via {$this->site->domain}" : 'Du er invitert til '.config('app.name'))
                ->line("{$this->invitedBy} har gitt deg tilgang til {$what}.")
                ->action('Velg passord', $link)
                ->line('Lenken virker i '.intdiv($hours, 24).' dager.');
        }

        return $mail->subject('Velg nytt passord')
            ->line('Du ba om å få velge nytt passord til '.config('app.name').'.')
            ->action('Velg nytt passord', $link)
            ->line("Lenken virker i {$hours} timer. Ba du ikke om dette, kan du se bort fra e-posten.");
    }
}
