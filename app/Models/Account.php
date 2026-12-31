<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $fillable = ['type', 'name', 'reply_to', 'logo_path'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    public function isAgency(): bool
    {
        return $this->type === 'agency';
    }

    /** The name reports and shared pages are sent under. */
    public function senderName(): string
    {
        return $this->isAgency() ? $this->name : config('app.name');
    }
}
