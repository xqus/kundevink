<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ReportRecipient extends Model
{
    protected $fillable = ['site_id', 'name', 'email', 'unsubscribed_at'];

    protected function casts(): array
    {
        return ['unsubscribed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (ReportRecipient $recipient) => $recipient->token ??= Str::random(40));
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
