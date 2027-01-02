<?php

namespace App\Models;

use App\Stats\Dimension;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Site extends Model
{
    use HasFactory;

    protected $fillable = ['account_id', 'name', 'domain', 'timezone', 'report_frequency', 'first_hit_at', 'rolled_through', 'is_public', 'public_parts'];

    /** Days, hours and the Monday email follow the clock where the site belongs. */
    protected $attributes = ['timezone' => 'Europe/Oslo'];

    protected function casts(): array
    {
        return ['first_hit_at' => 'datetime', 'is_public' => 'boolean', 'public_parts' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Site $site) => $site->public_id ??= Str::lower(Str::random(12)));

        // Further west it may still be a day that already has its total. Then that day must be counted again.
        static::updating(function (Site $site) {
            if ($site->isDirty('timezone') && $site->rolled_through) {
                $site->rolled_through = min($site->rolled_through, $site->today()->subDay()->toDateString());
            }
        });

        // These tables are partitioned, so MySQL cannot cascade to them.
        static::deleting(function (Site $site) {
            $site->searchConnection?->delete(); // Also gives the key back to Google.
            foreach (['visits', 'events', 'daily_stats'] as $table) {
                DB::table($table)->where('site_id', $site->id)->delete();
            }
            // Hits that wait, or that could not be processed.
            DB::table('incoming_hits')->where('payload->site_id', $site->id)->delete();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function clients(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /** Offers that are not accepted yet. */
    public function invitations(): HasMany
    {
        return $this->hasMany(SiteInvitation::class);
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(ReportRecipient::class);
    }

    public function savedViews(): HasMany
    {
        return $this->hasMany(SavedView::class);
    }

    public function actionRules(): HasMany
    {
        return $this->hasMany(ActionRule::class);
    }

    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    public function funnels(): HasMany
    {
        return $this->hasMany(Funnel::class);
    }

    public function searchConnection(): HasOne
    {
        return $this->hasOne(SearchConnection::class);
    }

    public function today(): Carbon
    {
        return now($this->timezone)->startOfDay();
    }

    /** The first day with numbers, or today for a site without any yet. */
    public function firstDay(): Carbon
    {
        $day = DB::table('daily_stats')->where(['site_id' => $this->id, 'dimension' => Dimension::TOTAL])->min('day')
            ?? $this->first_hit_at?->copy()->timezone($this->timezone)->toDateString();

        return $day ? Carbon::parse($day, $this->timezone)->startOfDay() : $this->today();
    }

    /** The first day that still has single visits. */
    public function rawSince(): Carbon
    {
        return $this->today()->subDays(config('product.retention_days') - 1);
    }

    /** The date in the time zone that is furthest behind. Days before this are over for every site. */
    public static function earliestToday(): string
    {
        return self::query()->distinct()->pluck('timezone')->push(config('product.timezone'))
            ->map(fn (string $zone) => now($zone)->toDateString())->min();
    }

    /** The domain as people write it: "blåbær.no" instead of "xn--blbr-roah.no". */
    protected function host(): Attribute
    {
        return Attribute::get(fn () => readable_host($this->domain));
    }

    /** The page itself, on the site. Paths come from browsers we do not control, so every part is encoded and the domain is always ours. */
    public function pageUrl(string $path): string
    {
        $scheme = $this->domain === 'localhost' ? 'http' : 'https';

        return "{$scheme}://{$this->domain}/".implode('/', array_map(rawurlencode(...), explode('/', ltrim($path, '/'))));
    }

    public function snippet(): string
    {
        return '<script defer src="'.url('/k.js').'" data-site="'.$this->public_id.'"></script>';
    }

    /** Turns "https://www.Eksempel.no/side" into "eksempel.no". */
    public static function normaliseDomain(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $host = parse_url(str_contains($value, '://') ? $value : 'https://'.$value, PHP_URL_HOST) ?: '';
        $host = preg_replace('/^www\./', '', $host);

        return idn_or_self($host);
    }

    public function ownsHost(string $host): bool
    {
        $host = idn_or_self(mb_strtolower($host));

        return $host === $this->domain || str_ends_with($host, '.'.$this->domain);
    }
}
