<?php

namespace App\Models;

use App\Notifications\SetPassword;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['account_id', 'name', 'email', 'password', 'theme', 'match_weekdays', 'view_choices'];

    protected $attributes = ['is_admin' => false];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'match_weekdays' => 'boolean', 'view_choices' => 'array', 'is_admin' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::created(fn (User $user) => WaitingListEntry::where('email', $user->email)->delete());
    }

    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value) => mb_strtolower(trim($value)));
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** Sites someone without an account of their own has been invited to. */
    public function invitedSites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class);
    }

    public function visibleSites()
    {
        return Site::query()->where(function ($query) {
            $query->whereIn('id', $this->invitedSites()->select('sites.id'));
            if ($this->account_id) {
                $query->orWhere('account_id', $this->account_id);
            }
        })->orderBy('name');
    }

    public function manages(Site $site): bool
    {
        return $this->account_id !== null && $this->account_id === $site->account_id;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new SetPassword($token));
    }

    /** The first letter of the first and last name, for the menu at the top. */
    public function initials(): string
    {
        $words = preg_split('/\s+/u', trim($this->name), -1, PREG_SPLIT_NO_EMPTY);

        return mb_strtoupper(mb_substr($words[0] ?? '', 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
    }
}
