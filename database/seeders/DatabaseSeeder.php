<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\FunnelStep;
use App\Models\Site;
use App\Models\User;
use App\Stats\Funnels;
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

    private const SOURCES = [['Google', 'search', 58], ['direct', 'direct', 19], ['Facebook', 'social', 12], ['Gule Sider', 'directory', 7], ['Bing', 'search', 3], ['ChatGPT', 'ai', 2]];

    private const DEVICES = [['mobile', 'Safari', 'iOS', 36], ['mobile', 'Chrome', 'Android', 24], ['desktop', 'Chrome', 'Windows', 20], ['desktop', 'Edge', 'Windows', 10], ['tablet', 'Safari', 'iOS', 6], ['desktop', 'Safari', 'macOS', 4]];

    private const CITIES = [['Bergen', 'NO', 62], ['Askøy', 'NO', 12], ['Os', 'NO', 8], ['Oslo', 'NO', 7], ['Stavanger', 'NO', 5], ['', 'NO', 4], ['København', 'DK', 2]];

    /** The page that is a goal, and the name of the goal. */
    private const GOAL = ['/befaring/takk', 'Bestilte befaring'];

    private const ACTIONS = [['phone', 52], ['form', 28], ['email', 14], [self::GOAL[1], 6]];

    /** Search term => [impressions per day, share that clicks, position]. */
    private const SEARCHES = [
        'eksempel rørlegger' => [14, 0.46, 1.2], 'rørlegger askøy' => [22, 0.15, 3.1], 'rørlegger bergen' => [95, 0.018, 9.4],
        'bytte varmtvannsbereder pris' => [48, 0.05, 5.2], 'akutt rørlegger' => [30, 0.05, 6.8], 'pris nytt bad' => [41, 0.02, 11.3],
        'varmtvannsbereder lekker' => [26, 0.05, 6.1], 'rørlegger os' => [9, 0.13, 3.9], 'totalrenovere bad' => [33, 0.014, 13.7],
        'rørlegger timepris' => [38, 0.016, 10.2], 'tett avløp kjøkken' => [18, 0.02, 12.5], 'eksempel rørlegger telefon' => [3, 0.5, 1.0],
    ];

    public function run(): void
    {
        abort_if(app()->isProduction(), 1, 'Eksempeldata skal ikke inn i produksjon.');
        mt_srand(20);

        $business = Account::create(['name' => 'Eksempel Rørlegger AS']);
        $agency = Account::create(['name' => 'Nordlys Web (eksempel)', 'white_label' => true, 'reply_to' => 'post@nordlys.example']);
        User::create(['account_id' => $business->id, 'name' => 'Kari Eksempel', 'email' => 'kari@example.com', 'password' => 'password-for-testing']);
        User::create(['account_id' => $agency->id, 'name' => 'Ola Eksempel', 'email' => 'agency@example.com', 'password' => 'password-for-testing']);

        DB::table('places')->insertOrIgnore(array_map(fn ($place) => array_combine(['country', 'city', 'lat', 'lon'], $place), [
            ['NO', 'Bergen', 60.4, 5.3], ['NO', 'Askøy', 60.5, 5.1], ['NO', 'Os', 60.2, 5.5], ['NO', 'Oslo', 59.9, 10.8], ['NO', 'Stavanger', 59.0, 5.7], ['DK', 'København', 55.7, 12.6],
        ]));
        $this->fill($business->sites()->create(['name' => 'Eksempel Rørlegger AS', 'domain' => 'eksempel-rorlegger.example']), 40, 180);
        foreach ([['Fjordvik Rør', 'fjordvik.example', 24], ['Solsiden Tannlege', 'solsiden.example', 34], ['Hagen Regnskap', 'hagen.example', 9], ['Bakke Bygg', 'bakke.example', 16], ['Lia Fysioterapi', 'lia.example', 20], ['Vestre Frisør', 'vestre.example', 12]] as [$name, $domain, $size]) {
            $this->fill($agency->sites()->create(['name' => $name, 'domain' => $domain]), $size, 60);
        }
        $agency->sites()->create(['name' => 'Ny Kunde AS', 'domain' => 'nykunde.example']);
        User::create(['account_id' => $agency->id, 'name' => 'Ingrid Eksempel', 'email' => 'ingrid@nordlys.example', 'password' => 'password-for-testing']);
        $client = $agency->sites()->orderBy('id')->first();
        $client->clients()->attach(User::create(['name' => 'Jon Fjordvik', 'email' => 'jon@fjordvik.example', 'password' => 'password-for-testing']));
        $client->invitations()->forceCreate(['name' => 'Siri Fjordvik', 'email' => 'siri@fjordvik.example', 'token' => hash('sha256', 'example'), 'sent_at' => now()]);
        $client->recipients()->create(['name' => 'Jon Fjordvik', 'email' => 'jon@fjordvik.example']);
        Site::first()->recipients()->create(['name' => 'Kari Eksempel', 'email' => 'kari@example.com']);
        $this->search(Site::first());
    }

    private function fill(Site $site, int $size, int $days): void
    {
        $now = now(config('product.timezone'));
        $goal = $site->goals()->create(['name' => self::GOAL[1], 'pattern' => self::GOAL[0], 'is_lead' => true]);
        $site->goals()->create(['name' => 'Lastet ned prisliste']);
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
                $thanked = null;

                foreach ($paths as $i => $path) {
                    $time = $at->copy()->addSeconds($i * 45);
                    $events[] = $this->event($site, $id, $day, $time, 'pageview', '', false, $path);
                    if (! $contacted && mt_rand(1, 300) <= self::PAGES[$path][2] * ($device === 'desktop' ? 2 : 3)) {
                        $contacted = true;
                        $action = $this->event($site, $id, $day, $time->copy()->addSeconds(30), 'action', $this->pick(self::ACTIONS)[0], true, $path);
                        if ($action['name'] === $goal->name) {
                            $thanked = $i;
                            $events[] = $this->event($site, $id, $day, $time->copy()->addSeconds(30), 'pageview', '', false, $goal->pattern);
                            $action = ['path' => $goal->pattern, 'goal_id' => $goal->id, 'meta' => null] + $action;
                        }
                        $events[] = $action;
                    }
                }
                if ($thanked !== null) {
                    array_splice($paths, $thanked + 1, 0, [$goal->pattern]);
                }
                if (mt_rand(1, 40) === 1) {
                    $events[] = $this->event($site, $id, $day, $at, 'action', 'Lastet ned prisliste', false, $paths[0]);
                }
                $visits[] = [
                    'id' => $id, 'site_id' => $site->id, 'day' => $day->toDateString(), 'hour' => $start->hour,
                    // Now and then the same person comes back later in the day.
                    'visitor' => md5($site->id.$day->toDateString().($n % 5 === 4 ? $n - 1 : $n)),
                    'started_at' => $at, 'last_seen_at' => $at->copy()->addSeconds(count($paths) * 45),
                    'seconds' => count($paths) * mt_rand(20, 75), 'pageviews' => count($paths), 'leads' => (int) $contacted,
                    'entry_path' => $paths[0], 'exit_path' => end($paths), 'source' => $source,
                    'channel' => $utm[0] ? 'ads' : $channel, 'utm_source' => $utm[0], 'utm_medium' => $utm[1], 'utm_campaign' => $utm[2],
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
        DB::table('pages')->insert(['site_id' => $site->id, 'path' => $goal->pattern, 'title' => 'Takk for bestillingen | Eksempel Rørlegger']);
        $site->update(['first_hit_at' => $now->copy()->subDays($days)->utc()]);
        app(Rollup::class)->catchUp($site->fresh());
        $page = fn (string $path) => ['kind' => FunnelStep::PAGE, 'value' => $path, 'goal_id' => null];
        $event = fn (string $name) => ['kind' => FunnelStep::EVENT, 'value' => $name, 'goal_id' => null];
        app(Funnels::class)->save($site, null, 'Fra forsiden til telefonen', [$page('/'), $page('/priser'), $event('phone')]);
        app(Funnels::class)->save($site, null, 'Fra kontaktsiden til skjema', [$page('/kontakt'), $event('form')]);
    }

    /** As if the site was connected to Google Search Console, which is two days behind. */
    private function search(Site $site): void
    {
        $site->searchConnection()->create([
            'google_email' => 'kari@example.com', 'refresh_token' => 'invented', 'property' => 'sc-domain:'.$site->domain,
            'oldest_day' => $site->today()->subMonthsNoOverflow(16)->toDateString(), 'fetched_at' => now(),
        ]);
        $rows = [];
        for ($back = 180; $back >= 2; $back--) {
            $day = $site->today()->subDays($back);
            $total = ['clicks' => 0, 'impressions' => 0, 'position' => 0];
            $add = function (string $term, int $clicks, int $impressions, float $position) use (&$rows, &$total, $site, $day) {
                if ($term !== '') {
                    $rows[] = ['site_id' => $site->id, 'day' => $day->toDateString(), 'term' => $term, 'clicks' => $clicks, 'impressions' => $impressions, 'position' => $position];
                }
                $total = ['clicks' => $total['clicks'] + $clicks, 'impressions' => $total['impressions'] + $impressions, 'position' => $total['position'] + $position * $impressions];
            };
            foreach (self::SEARCHES as $term => [$perDay, $share, $position]) {
                $impressions = max(1, (int) round($perDay * (1.2 - 0.4 * $back / 180) * ($day->isWeekend() ? 0.6 : 1) * mt_rand(75, 125) / 100));
                $clicks = count(array_filter(range(1, $impressions), fn () => mt_rand(1, 1000) <= $share * 1000));
                $add($term, $clicks, $impressions, max(1, $position + mt_rand(-8, 8) / 10));
            }
            // Searches so rare that Google only counts them in the total.
            $add('', mt_rand(1, 5), mt_rand(40, 70), 14);
            $rows[] = ['site_id' => $site->id, 'day' => $day->toDateString(), 'term' => '', 'position' => $total['position'] / $total['impressions']] + $total;
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('search_terms')->insert(array_map(fn (array $row) => array_merge(array_fill_keys(['site_id', 'day', 'term', 'clicks', 'impressions', 'position'], null), $row), $chunk));
        }
    }

    private function event(Site $site, int $visit, Carbon $day, Carbon $at, string $kind, string $name, bool $isLead, string $path): array
    {
        return [
            'site_id' => $site->id, 'visit_id' => $visit, 'day' => $day->toDateString(),
            'hour' => $at->copy()->timezone(config('product.timezone'))->hour, 'occurred_at' => $at->copy(),
            'kind' => $kind, 'goal_id' => null, 'name' => $name, 'is_lead' => $isLead, 'path' => $path,
            'meta' => json_encode(array_filter([
                'sidetype' => match ($path) {
                    '/' => 'forside',
                    '/priser', '/kontakt', '/om-oss' => 'informasjon',
                    default => 'tjeneste',
                },
                'placement' => $kind === 'action' ? ['header', 'header nav', 'main', 'main', 'footer'][mt_rand(0, 4)] : null,
                'button' => $name === 'form' ? ['Send forespørsel', 'Send forespørsel', 'Få pristilbud'][mt_rand(0, 2)] : null,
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
