<?php

namespace App\Models;

use App\Search\SearchConsole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** Read-only access to the numbers Google Search Console has for a site. */
class SearchConnection extends Model
{
    protected $fillable = ['google_email', 'refresh_token', 'property', 'oldest_day', 'fetched_at', 'lost_access_at'];

    protected $hidden = ['refresh_token'];

    protected function casts(): array
    {
        return ['refresh_token' => 'encrypted', 'oldest_day' => 'date', 'fetched_at' => 'datetime', 'lost_access_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleted(function (SearchConnection $connection) {
            DB::table('search_terms')->where('site_id', $connection->site_id)->delete();
            app(SearchConsole::class)->release($connection->google_email, $connection->refresh_token);
        });
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** Another property has other numbers, so everything is fetched again. */
    public function choose(string $property): void
    {
        if ($property !== $this->property) {
            DB::table('search_terms')->where('site_id', $this->site_id)->delete();
            $this->fill(['property' => $property, 'oldest_day' => null, 'fetched_at' => null]);
        }
        $this->fill(['lost_access_at' => null])->save();
    }

    /** The property as people know it: "eksempel.no" for a whole domain, otherwise the address. */
    public static function propertyName(string $property): string
    {
        return str_starts_with($property, 'sc-domain:') ? readable_host(substr($property, 10)).' (hele domenet)' : $property;
    }
}
