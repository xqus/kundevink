<?php

namespace App\Mail;

use App\Models\ReportRecipient;
use App\Reports\Report;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\Storage;

class MondayReport extends Mailable
{
    /** Without a recipient the email is a preview or a test, and has no personal links. */
    public function __construct(public Report $report, public ?ReportRecipient $recipient = null) {}

    public function envelope(): Envelope
    {
        $account = $this->report->site->account;
        $contact = config('kundevink.contact_email');
        $replyTo = match (true) {
            ! $account->hasWhiteLabel() => $contact ? new Address($contact, config('app.name')) : null,
            (bool) $account->reply_to => new Address($account->reply_to, $account->name),
            default => null,
        };

        return new Envelope(
            from: new Address(config('mail.from.address'), $account->senderName()),
            replyTo: array_filter([$replyTo]),
            subject: ($this->recipient ? '' : 'Test: ').$this->report->subject(),
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: $this->recipient ? [
            'List-Unsubscribe' => '<'.route('reports.unsubscribe', $this->recipient->token).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ] : []);
    }

    public function content(): Content
    {
        $site = $this->report->site;
        $range = ['from' => $this->report->from->toDateString(), 'to' => $this->report->to->toDateString()];
        $logo = $site->account->hasWhiteLabel() ? $site->account->logo_path : null;

        return new Content(
            view: 'mail.report',
            text: 'mail.report-text',
            with: [
                'site' => $site,
                'account' => $site->account,
                'link' => $this->recipient
                    ? route('shared', ['token' => $this->recipient->token] + $range)
                    : route('dashboard', ['site' => $site] + $range),
                'unsubscribe' => $this->recipient ? route('reports.unsubscribe', $this->recipient->token) : null,
                'logo' => $logo && Storage::disk('public')->exists($logo) ? Storage::disk('public')->path($logo) : null,
            ],
        );
    }
}
