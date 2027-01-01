<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use MaxMind\Db\Reader;
use Throwable;

class DownloadGeoData extends Command
{
    protected $signature = 'geo:download';

    /** The name from before, in case a server still calls it. */
    protected $aliases = ['kundevink:stedsdata'];

    protected $description = 'Download free location data from DB-IP (CC BY 4.0)';

    public function handle(): int
    {
        $target = config('kundevink.geo_database');
        File::ensureDirectoryExists(dirname($target));
        $packed = $target.'.gz';
        $unpacked = $target.'.new';

        // The new month's file can be a few days late.
        foreach ([now(), now()->subMonthNoOverflow()] as $month) {
            $url = 'https://download.db-ip.com/free/dbip-city-lite-'.$month->format('Y-m').'.mmdb.gz';
            try {
                Http::connectTimeout(10)->timeout(300)->retry(3, 2000, fn (Throwable $e): bool => $e instanceof ConnectionException)->sink($packed)->get($url)->throw();
                $this->unpack($packed, $unpacked);
                (new Reader($unpacked))->close();
                File::move($unpacked, $target);
                $this->info('Location data updated.');

                return self::SUCCESS;
            } catch (Throwable $e) {
                $this->warn($url.': '.$e->getMessage());
            } finally {
                File::delete([$packed, $unpacked]);
            }
        }

        return self::FAILURE;
    }

    private function unpack(string $from, string $to): void
    {
        $in = gzopen($from, 'rb');
        $out = fopen($to, 'wb');
        while (! gzeof($in)) {
            fwrite($out, gzread($in, 1 << 20));
        }
        gzclose($in);
        fclose($out);
    }
}
