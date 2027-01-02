<?php

namespace App\Models;

use App\Support\PathPattern;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Something the owner wants visitors to do: open a page, or an event the site sends. Only pages have a pattern. */
class Goal extends Model
{
    protected $fillable = ['site_id', 'name', 'pattern', 'is_lead'];

    protected function casts(): array
    {
        return ['is_lead' => 'boolean'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function isPage(): bool
    {
        return $this->pattern !== null;
    }

    public function matches(string $path): bool
    {
        return $this->isPage() && PathPattern::matches($this->pattern, $path);
    }
}
