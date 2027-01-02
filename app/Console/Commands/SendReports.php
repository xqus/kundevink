<?php

namespace App\Console\Commands;

use App\Mail\MondayReport;
use App\Models\Site;
use App\Reports\Report;
use App\Support\MailProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendReports extends Command
{
    protected $signature = 'reports:send';

    /** The name from before, in case a server still calls it. */
    protected $aliases = ['kundevink:mandagsmail'];

    protected $description = 'Send the Monday email to everyone who has not had it for this period';

    public function handle(): int
    {
        // The log driver accepts everything, so the reports would be marked as sent and never arrive.
        if (MailProvider::isMissing()) {
            $this->error('No mail provider is set up. Nothing was sent.');

            return self::FAILURE;
        }

        $sent = $failed = 0;
        // Monday morning comes at different times around the world.
        $zones = Site::query()->distinct()->pluck('timezone')->filter(function (string $zone) {
            $now = now($zone);

            return $now->isMonday() && $now->hour >= Report::SEND_HOUR && $now->hour < 12;
        });

        $sites = Site::with(['account', 'recipients' => fn ($query) => $query->whereNull('unsubscribed_at')])
            ->whereIn('timezone', $zones)->where('report_frequency', '!=', 'off')->whereNotNull('first_hit_at')
            // A closed account gets no numbers, and those it shares with are not told why.
            ->whereDoesntHave('account.invoicePlan', fn ($query) => $query->whereNotNull('closed_at'))->lazyById(100);

        foreach ($sites as $site) {
            // Monthly reports go out on the first Monday of the month.
            if ($site->recipients->isEmpty() || ($site->report_frequency === 'monthly' && $site->today()->day > 7)) {
                continue;
            }
            $report = Report::latest($site);
            // A site that was connected after the period ended has nothing to tell yet.
            if ($site->first_hit_at->gt($report->to->copy()->endOfDay())) {
                continue;
            }

            foreach ($site->recipients as $recipient) {
                $key = [
                    'report_recipient_id' => $recipient->id,
                    'period_start' => $report->from->toDateString(),
                    'period_end' => $report->to->toDateString(),
                ];
                // Reserve first, so that two runs can never both send.
                if (! DB::table('sent_reports')->insertOrIgnore($key)) {
                    continue;
                }
                try {
                    Mail::to($recipient->email, $recipient->name)->send(new MondayReport($report, $recipient));
                    DB::table('sent_reports')->where($key)->update(['sent_at' => now()]);
                    $sent++;
                } catch (Throwable $e) {
                    report($e);
                    DB::table('sent_reports')->where($key)->delete();
                    $failed++;
                }
            }
        }
        // Reserved by a run that stopped halfway. Nobody knows if it arrived, so it is not sent again, but someone must look.
        $unknown = $zones->isEmpty() ? 0 : DB::table('sent_reports')->whereNull('sent_at')->where('period_end', '>=', now()->subDays(8)->toDateString())->count();
        $this->info("{$sent} sent, {$failed} failed, {$unknown} stopped halfway.");

        return $failed || $unknown ? self::FAILURE : self::SUCCESS;
    }
}
