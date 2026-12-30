<?php

namespace App\Console\Commands;

use App\Mail\MondayReport;
use App\Models\Site;
use App\Reports\Report;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendReports extends Command
{
    protected $signature = 'kundevink:mandagsmail';

    protected $description = 'Sender mandagsmailen til alle som ikke har fått den for denne perioden';

    public function handle(): int
    {
        $sent = $failed = 0;
        // Monthly reports go out on the first Monday of the month.
        $frequencies = local_now()->day <= 7 ? ['weekly', 'monthly'] : ['weekly'];

        $sites = Site::with(['account', 'recipients' => fn ($query) => $query->whereNull('unsubscribed_at')])
            ->whereIn('report_frequency', $frequencies)->whereNotNull('first_hit_at')->lazyById(100);

        foreach ($sites as $site) {
            if ($site->recipients->isEmpty()) {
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
        $this->info("{$sent} sendt, {$failed} feilet.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
