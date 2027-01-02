<?php

namespace App\Mail;

use App\Models\WaitingListEntry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells us that someone joined. Plain text, since a stranger wrote what is in it. An answer goes to the one who joined. */
class WaitingListJoined extends Mailable
{
    public function __construct(public WaitingListEntry $entry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('app.name')),
            replyTo: [new Address($this->entry->email)],
            subject: 'Ny på ventelisten: '.$this->entry->email,
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.waiting-list-text', with: ['count' => WaitingListEntry::count()]);
    }
}
