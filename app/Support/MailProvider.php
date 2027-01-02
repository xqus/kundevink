<?php

namespace App\Support;

class MailProvider
{
    /** True while email only ends up in the log file, which Laravel reports as sent. */
    public static function isMissing(): bool
    {
        return config('mail.mailers.'.config('mail.default').'.transport') === 'log';
    }
}
