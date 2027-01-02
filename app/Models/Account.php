<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    public function invoicePlan(): HasOne
    {
        return $this->hasOne(InvoicePlan::class);
    }

    /** Someone has marked that a payment is missing. Only the people on the account are told, never those they share with. */
    public function isUnpaid(): bool
    {
        return $this->loadMissing('invoicePlan')->invoicePlan?->unpaid_since !== null;
    }

    /** The numbers are out of reach until the payment is in. Visits are still counted. */
    public function isClosed(): bool
    {
        return $this->loadMissing('invoicePlan')->invoicePlan?->closed_at !== null;
    }

    /** Free for good: nothing to invoice, and no reason to ask for invoice details. */
    public function isAlwaysFree(): bool
    {
        return $this->loadMissing('invoicePlan')->invoicePlan?->state === InvoicePlan::FREE;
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
