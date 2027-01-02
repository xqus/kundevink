<?php

namespace App\Support;

class MailProvider
{
    /** True while email only ends up in the log file, which Laravel reports as sent, or the key for Mailgun is not filled in. */
    public static function isMissing(): bool
    {
        return self::transport() === 'log'
            || (self::isMailgun() && (blank(config('services.mailgun.secret')) || blank(config('services.mailgun.domain'))));
    }

    public static function isMailgun(): bool
    {
        return self::transport() === 'mailgun';
    }

    private static function transport(): ?string
    {
        return config('mail.mailers.'.config('mail.default').'.transport');
    }
}
