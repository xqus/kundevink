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

        $mail = (new MailMessage)->greeting('Hei!')->salutation('Hilsen '.($this->invitedBy ?? 'Kundevink'));

        if ($this->invitedBy) {
            $what = $this->site ? "statistikken for {$this->site->domain}" : 'kontoen deres i Kundevink';

            return $mail->from(config('mail.from.address'), $this->invitedBy)
                ->subject($this->site ? "Se hvem som tar kontakt via {$this->site->domain}" : 'Du er invitert til Kundevink')
                ->line("{$this->invitedBy} har gitt deg tilgang til {$what}.")
                ->action('Velg passord', $link)
                ->line('Lenken virker i '.intdiv($hours, 24).' dager.');
        }

        return $mail->subject('Velg nytt passord')
            ->line('Du ba om å få velge nytt passord til Kundevink.')
            ->action('Velg nytt passord', $link)
            ->line("Lenken virker i {$hours} timer. Ba du ikke om dette, kan du se bort fra e-posten.");
    }
}
