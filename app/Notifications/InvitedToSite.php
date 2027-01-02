<?php

namespace App\Notifications;

use App\Models\SiteInvitation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The same words whether or not the address already has a user. */
class InvitedToSite extends Notification
{
    public function __construct(private readonly SiteInvitation $invitation, private readonly string $token) {}

    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        $site = $this->invitation->site;
        $account = $site->account;
        // The same rule as for the reports: their own name with white label, or else the product's.
        $sender = $account->senderName();

        return (new MailMessage)->markdown('mail.password', ['sender' => $sender])
            ->from(config('mail.from.address'), $sender)->greeting('Hei!')->salutation('Hilsen '.$sender)
            ->subject("Se hvem som tar kontakt via {$site->host}")
            ->line("{$account->name} vil dele statistikken for {$site->host} med deg. Du kan se tallene, men ikke endre noe.")
            ->action('Se invitasjonen', route('invitation', $this->token))
            ->line('Lenken er bare til deg, og virker i '.SiteInvitation::DAYS.' dager. Kjenner du ikke avsenderen, kan du se bort fra e-posten. Da får du ikke tilgang, og ingenting skjer.');
    }
}
