<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $fillable = ['name', 'white_label', 'reply_to', 'logo_path'];

    protected $attributes = ['white_label' => false];

    protected function casts(): array
    {
        return ['white_label' => 'boolean'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    /** An add-on: reports, invitations and shared dashboards carry the account's own name, logo and reply address. */
    public function hasWhiteLabel(): bool
    {
        return $this->white_label;
    }

    /** The name reports and shared pages are sent under. */
    public function senderName(): string
    {
        return $this->hasWhiteLabel() ? $this->name : config('app.name');
    }
}
