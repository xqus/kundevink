<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Site;
use App\Models\User;
use App\Stats\Rollup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Invented numbers for local development. Never run this in production. */
class DatabaseSeeder extends Seeder
{
    private const PAGES = [
        '/' => ['Eksempel Rørlegger', 30, 3],
        '/priser' => ['Priser | Eksempel Rørlegger', 16, 5],
        '/bytte-varmtvannsbereder' => ['Bytte varmtvannsbereder | Eksempel Rørlegger', 14, 0],
        '/kontakt' => ['Kontakt oss | Eksempel Rørlegger', 10, 9],
        '/bad-og-vatrom' => ['Bad og våtrom | Eksempel Rørlegger', 8, 1],
        '/rorlegger-askoy' => ['Rørlegger på Askøy | Eksempel Rørlegger', 6, 4],
        '/om-oss' => ['Om oss | Eksempel Rørlegger', 5, 1],
    ];

    private const SOURCES = [['Google', 'Søk', 58], ['Direkte', 'Direkte', 19], ['Facebook', 'Sosiale medier', 12], ['Gule Sider', 'Kataloger', 7], ['Bing', 'Søk', 3], ['ChatGPT', 'KI-assistenter', 2]];

    private const DEVICES = [['Mobil', 'Safari', 'iOS', 36], ['Mobil', 'Chrome', 'Android', 24], ['PC', 'Chrome', 'Windows', 20], ['PC', 'Edge', 'Windows', 10], ['Nettbrett', 'Safari', 'iOS', 6], ['PC', 'Safari', 'macOS', 4]];

    private const CITIES = [['Bergen', 'NO', 62], ['Askøy', 'NO', 12], ['Os', 'NO', 8], ['Oslo', 'NO', 7], ['Stavanger', 'NO', 5], ['', 'NO', 4], ['København', 'DK', 2]];

    private const ACTIONS = [['telefon', 52], ['skjema', 28], ['epost', 14], ['Bestilte befaring', 6]];

    public function run(): void
    {
        abort_if(app()->isProduction(), 1, 'Eksempeldata skal ikke inn i produksjon.');
        mt_srand(20);

        $standalone = Account::create(['type' => 'standalone', 'name' => 'Eksempel Rørlegger AS']);
        $agency = Account::create(['type' => 'agency', 'name' => 'Nordlys Web (eksempel)', 'reply_to' => 'post@nordlys.example']);
        User::create(['account_id' => $standalone->id, 'name' => 'Kari Eksempel', 'email' => 'kari@example.com', 'password' => 'passord-til-test']);
        User::create(['account_id' => $agency->id, 'name' => 'Ola Eksempel', 'email' => 'byra@example.com', 'password' => 'passord-til-test']);

        DB::table('places')->insertOrIgnore(array_map(fn ($place) => array_combine(['country', 'city', 'lat', 'lon'], $place), [
            ['NO', 'Bergen', 60.4, 5.3], ['NO', 'Askøy', 60.5, 5.1], ['NO', 'Os', 60.2, 5.5], ['NO', 'Oslo', 59.9, 10.8], ['NO', 'Stavanger', 59.0, 5.7], ['DK', 'København', 55.7, 12.6],
        ]));
        $this->fill($standalone->sites()->create(['name' => 'Eksempel Rørlegger AS', 'domain' => 'eksempel-rorlegger.example']), 40, 180);
        foreach ([['Fjordvik Rør', 'fjordvik.example', 24], ['Solsiden Tannlege', 'solsiden.example', 34], ['Hagen Regnskap', 'hagen.example', 9], ['Bakke Bygg', 'bakke.example', 16], ['Lia Fysioterapi', 'lia.example', 20], ['Vestre Frisør', 'vestre.example', 12]] as [$name, $domain, $size]) {
            $this->fill($agency->sites()->create(['name' => $name, 'domain' => $domain]), $size, 60);
        }
        $agency->sites()->create(['name' => 'Ny Kunde AS', 'domain' => 'nykunde.example']);
        Site::first()->recipients()->create(['name' => 'Kari Eksempel', 'email' => 'kari@example.com']);
    }

    private function fill(Site $site, int $size, int $days): void
    {
        $now = now(config('kundevink.timezone'));
        $visits = $events = [];
        $id = (int) DB::table('visits')->max('id');

        for ($back = $days; $back >= 0; $back--) {
            $day = $now->copy()->startOfDay()->subDays($back);
            $weekday = $day->isWeekend() ? 0.55 : 1;
            $trend = 1.25 - 0.45 * $back / $days;
            $wave = 1 + 0.18 * sin($back / 4.5);
            $count = (int) round($size * $weekday * $trend * $wave * mt_rand(85, 115) / 100);

            for ($n = 0; $n < $count; $n++) {
                $start = $day->copy()->addMinutes($this->minute());
                if ($start->gt($now)) {
                    continue;
                }
                $id++;
                [$source, $channel] = $this->pick(self::SOURCES);
                [$device, $browser, $system] = $this->pick(self::DEVICES);
                [$city, $country] = $this->pick(self::CITIES);
                $utm = $source === 'Google' && mt_rand(1, 6) === 1 ? ['google-annonse', 'cpc', 'vinter'] : ['', '', ''];
                $at = $start->copy()->utc();
                $paths = $this->paths();
                $contacted = false;

                foreach ($paths as $i => $path) {
                    $time = $at->copy()->addSeconds($i * 45);
                    $events[] = $this->event($site, $id, $day, $time, 'pageview', '', false, $path);
                    if (! $contacted && mt_rand(1, 300) <= self::PAGES[$path][2] * ($device === 'PC' ? 2 : 3)) {
                        $contacted = true;
                        $events[] = $this->event($site, $id, $day, $time->copy()->addSeconds(30), 'action', $this->pick(self::ACTIONS)[0], true, $path);
                    }
                }
                if (mt_rand(1, 40) === 1) {
                    $events[] = $this->event($site, $id, $day, $at, 'action', 'Lastet ned prisliste', false, $paths[0]);
                }
                $visits[] = [
                    'id' => $id, 'site_id' => $site->id, 'day' => $day->toDateString(), 'hour' => $start->hour,
                    // Now and then the same person comes back later in the day.
                    'visitor' => md5($site->id.$day->toDateString().($n % 5 === 4 ? $n - 1 : $n)),
                    'started_at' => $at, 'last_seen_at' => $at->copy()->addSeconds(count($paths) * 45),
                    'seconds' => count($paths) * mt_rand(20, 75), 'pageviews' => count($paths), 'kundevink' => (int) $contacted,
                    'entry_path' => $paths[0], 'exit_path' => end($paths), 'source' => $source,
                    'channel' => $utm[0] ? 'Annonser' : $channel, 'utm_source' => $utm[0], 'utm_medium' => $utm[1], 'utm_campaign' => $utm[2],
                    'country' => $country, 'city' => $city, 'language' => mt_rand(1, 12) === 1 ? 'en' : 'no',
                    'device' => $device, 'browser' => $browser, 'system' => $system,
                ];
            }
        }

        foreach (['visits' => $visits, 'events' => $events] as $table => $rows) {
            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        }
        DB::table('pages')->insert(array_map(fn ($path, $page) => ['site_id' => $site->id, 'path' => $path, 'title' => $page[0]], array_keys(self::PAGES), self::PAGES));
        $site->update(['first_hit_at' => $now->copy()->subDays($days)->utc()]);
        app(Rollup::class)->catchUp($site->fresh());
    }

    private function event(Site $site, int $visit, Carbon $day, Carbon $at, string $kind, string $name, bool $isKundevink, string $path): array
    {
        return [
            'site_id' => $site->id, 'visit_id' => $visit, 'day' => $day->toDateString(),
            'hour' => $at->copy()->timezone(config('kundevink.timezone'))->hour, 'occurred_at' => $at->copy(),
            'kind' => $kind, 'name' => $name, 'is_kundevink' => $isKundevink, 'path' => $path,
            'meta' => json_encode(array_filter([
                'sidetype' => match ($path) {
                    '/' => 'forside',
                    '/priser', '/kontakt', '/om-oss' => 'informasjon',
                    default => 'tjeneste',
                },
                'plassering' => $kind === 'action' ? ['header', 'header nav', 'main', 'main', 'footer'][mt_rand(0, 4)] : null,
                'knapp' => $name === 'skjema' ? ['Send forespørsel', 'Send forespørsel', 'Få pristilbud'][mt_rand(0, 2)] : null,
            ])),
        ];
    }

    private function paths(): array
    {
        $pages = array_map(fn ($path, $page) => [$path, $page[1]], array_keys(self::PAGES), self::PAGES);
        $paths = [];
        for ($i = mt_rand(1, 4); $i > 0; $i--) {
            $paths[] = $this->pick($pages)[0];
        }

        return array_values(array_unique($paths));
    }

    private function minute(): int
    {
        return min(1439, max(0, (int) (780 + (mt_rand(-480, 480) + mt_rand(-240, 240)) * 0.9)));
    }

    /** Picks a row by the weight in its last column. */
    private function pick(array $rows): array
    {
        $roll = mt_rand(1, array_sum(array_map(fn ($row) => end($row), $rows)));
        foreach ($rows as $row) {
            if (($roll -= end($row)) <= 0) {
                return $row;
            }
        }

        return end($rows);
    }
}
