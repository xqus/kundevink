<?php

namespace App\Models;

use App\Support\PathPattern;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A page that counts as a lead when someone opens it. */
class Goal extends Model
{
    protected $fillable = ['site_id', 'name', 'pattern'];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function matches(string $path): bool
    {
        return PathPattern::matches($this->pattern, $path);
    }
}
