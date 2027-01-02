<?php

namespace App\Console\Commands;

use App\Mail\InvoicesToMake;
use App\Reports\InvoiceOverview;
use App\Support\MailProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendInvoiceOverview extends Command
{
    private const SEND_HOUR = 7;

    protected $signature = 'invoices:send
        {--preview : Show the next overview here, without sending it}';

    protected $description = 'Email ourselves the invoices to make this month, once, from the morning of the 1st';

    public function handle(): int
    {
        if ($this->option('preview')) {
            $overview = new InvoiceOverview(InvoiceOverview::nextMonth());
            $this->line($overview->isEmpty()
                ? "Nothing to invoice or follow up in {$overview->month->format('Y-m')}."
                : $overview->subject().PHP_EOL.PHP_EOL.view('mail.invoices-text', ['overview' => $overview])->render());

            return self::SUCCESS;
        }

        $now = now(config('product.timezone'));
        $month = InvoiceOverview::nextMonth();
        if ($month->format('Y-m') !== $now->format('Y-m') || ($now->day === 1 && $now->hour < self::SEND_HOUR)) {
            $this->info('Nothing to send now.');

            return self::SUCCESS;
        }
        if (MailProvider::isMissing() || ! config('product.contact_email')) {
            $this->error('No mail provider or contact address is set up. Nothing was sent.');

            return self::FAILURE;
        }

        $overview = new InvoiceOverview($month);
        // When the email fails, the month is not done, and the next run tries again.
        DB::transaction(function () use ($overview): void {
            $overview->markAsDone();
            if (! $overview->isEmpty()) {
                Mail::to(config('product.contact_email'))->send(new InvoicesToMake($overview));
            }
        });
        $this->info($overview->isEmpty() ? 'Nothing to invoice or follow up this month.' : 'Sent. Invoices to make: '.count($overview->invoices).'.');

        return self::SUCCESS;
    }
}
