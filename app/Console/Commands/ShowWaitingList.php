<?php

namespace App\Console\Commands;

use App\Models\WaitingListEntry;
use Illuminate\Console\Command;

class ShowWaitingList extends Command
{
    protected $signature = 'waiting-list
        {--remove= : Delete this email address from the list}';

    protected $description = 'Show who is on the waiting list, oldest first, or remove someone who asks for it';

    public function handle(): int
    {
        if ($this->option('remove') !== null) {
            $email = mb_strtolower(trim($this->option('remove')));
            if (! WaitingListEntry::where('email', $email)->delete()) {
                $this->error('That email address is not on the waiting list.');

                return self::FAILURE;
            }
            $this->info("Removed {$email} from the waiting list. Delete the email about it too.");

            return self::SUCCESS;
        }

        $entries = WaitingListEntry::oldest('id')->get();
        $this->info("On the waiting list: {$entries->count()}");
        if ($entries->isNotEmpty()) {
            $this->table(['Joined', 'Email', 'Website'], $entries->map(fn (WaitingListEntry $entry): array => [
                $entry->created_at->timezone(config('product.timezone'))->format('Y-m-d H:i'), $entry->email, $entry->website,
            ]));
        }

        return self::SUCCESS;
    }
}
