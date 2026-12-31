<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Site extends Model
{
    use HasFactory;

    protected $fillable = ['account_id', 'name', 'domain', 'report_frequency', 'first_hit_at', 'rolled_through', 'is_public', 'public_parts'];

    protected function casts(): array
    {
        return ['first_hit_at' => 'datetime', 'is_public' => 'boolean', 'public_parts' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Site $site) => $site->public_id ??= Str::lower(Str::random(12)));

        // These tables are partitioned, so MySQL cannot cascade to them.
        static::deleting(function (Site $site) {
            foreach (['visits', 'events', 'daily_stats'] as $table) {
                DB::table($table)->where('site_id', $site->id)->delete();
            }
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

    public function snippet(): string
    {
        return '<script defer src="'.url('/k.js').'" data-nettsted="'.$this->public_id.'"></script>';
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
