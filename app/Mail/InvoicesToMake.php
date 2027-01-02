<?php

namespace App\Mail;

use App\Reports\InvoiceOverview;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Only for ourselves: the invoices to make this month. */
class InvoicesToMake extends Mailable
{
    public function __construct(public InvoiceOverview $overview) {}

    public function envelope(): Envelope
    {
        return new Envelope(from: new Address(config('mail.from.address'), config('app.name')), subject: $this->overview->subject());
    }

    public function content(): Content
    {
        return new Content(view: 'mail.invoices', text: 'mail.invoices-text');
    }
}
