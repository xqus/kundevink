<?php

namespace App\Tracking;

use Illuminate\Support\Facades\DB;

/**
 * Recognises the same browser within one day and one site, without storing who it is.
 * The salt is random, changes every day and is deleted when the day is over, so the
 * hashes cannot be linked across days or traced back to an address.
 */
class VisitorHash
{
    public static function make(int $siteId, string $day, string $ip, string $agent): string
    {
        return substr(hash_hmac('sha256', $siteId.'|'.$ip.'|'.$agent, self::salt($day)), 0, 32);
    }

    private static function salt(string $day): string
    {
        $find = fn () => DB::table('daily_salts')->where('day', $day)->value('salt');

        if ($salt = $find()) {
            return $salt;
        }
        // Two requests can arrive at once on a new day. The first one decides.
        DB::table('daily_salts')->insertOrIgnore(['day' => $day, 'salt' => bin2hex(random_bytes(32))]);

        return $find();
    }

    public static function forgetBefore(string $day): void
    {
        DB::table('daily_salts')->where('day', '<', $day)->delete();
    }
}
