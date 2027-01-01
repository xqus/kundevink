<?php

namespace App\Search;

use App\Models\SearchConnection;
use App\Models\Site;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/** Talks to Google: signing in, and the Search Console API. Nothing about visitors is sent. */
class SearchConsole
{
    private const SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';

    private const API = 'https://www.googleapis.com/webmasters/v3/sites';

    /** Terms kept per day, those with the most clicks first. */
    public const TERMS_PER_DAY = 1000;

    public static function isConfigured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    /** Where the owner says yes. The email address only shows which Google account is connected. */
    public function consentUrl(string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => route('search.callback'),
            'response_type' => 'code',
            'scope' => 'openid email '.self::SCOPE,
            'access_type' => 'offline',
            // Without this Google leaves out the lasting key the second time someone connects.
            'prompt' => 'consent select_account',
            'state' => $state,
        ], encoding_type: PHP_QUERY_RFC3986);
    }

    /**
     * @return array{refresh_token: string, google_email: string}|null null when the owner did not tick the box for Search Console
     */
    public function exchange(string $code): ?array
    {
        $answer = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => route('search.callback'),
        ] + $this->client())->throw()->json();

        if (! in_array(self::SCOPE, explode(' ', $answer['scope'] ?? ''), true) || empty($answer['refresh_token'])) {
            return null;
        }
        // Comes straight from Google over TLS, so the signature does not have to be checked.
        $claims = json_decode(base64_decode(strtr(explode('.', $answer['id_token'] ?? '')[1] ?? '', '-_', '+/')) ?: '', true);

        return ['refresh_token' => $answer['refresh_token'], 'google_email' => (string) ($claims['email'] ?? '')];
    }

    /** A key that works for an hour. */
    public function accessToken(SearchConnection $connection): string
    {
        $response = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $connection->refresh_token,
        ] + $this->client());
        if ($response->json('error') === 'invalid_grant') {
            throw new LostAccess('The connection was removed at Google, or has expired.');
        }

        return $response->throw()->json('access_token');
    }

    /** @return list<string> the properties this Google account can read */
    public function properties(SearchConnection $connection): array
    {
        $response = Http::withToken($this->accessToken($connection))->timeout(15)->get(self::API);

        return collect($this->check($response)->json('siteEntry'))
            ->where('permissionLevel', '!=', 'siteUnverifiedUser')->pluck('siteUrl')->sort()->values()->all();
    }

    /**
     * The property that is certainly this site, or null when the owner has to choose.
     *
     * @param  list<string>  $properties
     */
    public static function match(Site $site, array $properties): ?string
    {
        if (in_array('sc-domain:'.$site->domain, $properties, true)) {
            return 'sc-domain:'.$site->domain;
        }
        $same = array_values(array_filter($properties, fn (string $property) => str_starts_with($property, 'http')
            && trim((string) parse_url($property, PHP_URL_PATH), '/') === '' && Site::normaliseDomain($property) === $site->domain));

        return count($same) === 1 ? $same[0] : null;
    }

    /** @return array<string, array{clicks: int, impressions: int, position: float}> day => everything, also searches without a name */
    public function totals(string $token, string $property, string $from, string $to): array
    {
        $response = Http::withToken($token)->timeout(30)->post($this->queryUrl($property), $this->query($from, $to, 'date', 1000));

        return self::rows($this->check($response));
    }

    /**
     * @param  list<string>  $days  asked for at the same time, so keep the list short
     * @return array<string, array<string, array{clicks: int, impressions: int, position: float}>> day => term => numbers
     */
    public function terms(string $token, string $property, array $days): array
    {
        $responses = Http::pool(fn (Pool $pool) => array_map(fn (string $day) => $pool->as($day)->withToken($token)->timeout(30)
            ->post($this->queryUrl($property), $this->query($day, $day, 'query', self::TERMS_PER_DAY)), $days));

        $terms = [];
        foreach ($days as $day) {
            $response = $responses[$day];
            $terms[$day] = self::rows($this->check($response instanceof Throwable ? throw $response : $response));
        }

        return $terms;
    }

    /** Gives the key back to Google. That ends every connection with the same Google account, so only when none are left. */
    public function release(string $email, string $token): void
    {
        if (! self::isConfigured() || SearchConnection::where('google_email', $email)->exists()) {
            return;
        }
        try {
            Http::asForm()->timeout(5)->post('https://oauth2.googleapis.com/revoke', ['token' => $token]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function client(): array
    {
        return ['client_id' => config('services.google.client_id'), 'client_secret' => config('services.google.client_secret')];
    }

    private function queryUrl(string $property): string
    {
        return self::API.'/'.rawurlencode($property).'/searchAnalytics/query';
    }

    /** "all" includes the newest days, which Google may still adjust. They are fetched again until they have settled. */
    private function query(string $from, string $to, string $dimension, int $limit): array
    {
        return ['startDate' => $from, 'endDate' => $to, 'dimensions' => [$dimension], 'rowLimit' => $limit, 'dataState' => 'all'];
    }

    private static function rows(Response $response): array
    {
        return collect($response->json('rows'))->mapWithKeys(fn (array $row) => [$row['keys'][0] => [
            'clicks' => (int) $row['clicks'], 'impressions' => (int) $row['impressions'], 'position' => (float) $row['position'],
        ]])->all();
    }

    private function check(Response $response): Response
    {
        // Google also answers 403 for too many requests, and when the API is off in our own project.
        if ($response->status() === 403 && in_array($response->json('error.errors.0.reason'), ['forbidden', 'insufficientPermissions'], true)) {
            throw new LostAccess('This Google account can no longer read the property.');
        }
        if ($response->failed()) {
            throw new RuntimeException('Search Console answered '.$response->status().': '.$response->json('error.message'));
        }

        return $response;
    }
}
