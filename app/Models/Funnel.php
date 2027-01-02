<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Steps we follow visits through, in order, to see where people leave. */
class Funnel extends Model
{
    protected $fillable = ['site_id', 'name', 'counted_from'];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(FunnelStep::class)->orderBy('position');
    }
}
