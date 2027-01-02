<?php

namespace App\Models;

use App\Notifications\SetPassword;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['account_id', 'name', 'email', 'password', 'theme', 'match_weekdays', 'view_choices'];

    protected $attributes = ['is_admin' => false];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'match_weekdays' => 'boolean', 'view_choices' => 'array', 'is_admin' => 'boolean', 'email_confirmed_at' => 'datetime'];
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

    /** Sites other accounts share with this person, who may also have an account of their own. Look, but not change. */
    public function invitedSites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class);
    }

    /**
     * Invitations to answer without the link in the email. Only for those who have shown that the address is theirs:
     * the first password can be chosen from a link that was passed on by hand, so it proves nothing.
     */
    public function siteInvitations(): Builder
    {
        return SiteInvitation::query()->open()->where('email', $this->email)
            ->when($this->email_confirmed_at === null, fn (Builder $query) => $query->whereRaw('1 = 0'));
    }

    /** Someone who has not shown that the address is theirs is only told to look in their email. */
    public function hasInvitationInEmail(): bool
    {
        return $this->email_confirmed_at === null && SiteInvitation::query()->open()->where('email', $this->email)->exists();
    }

    /** Call this only after a link that was sent to the address and shown to nobody else. */
    public function confirmEmail(): void
    {
        // Whoever created the user may still have the link for the first password. It must not open this one any more.
        DB::table('invitation_tokens')->where('email', $this->email)->delete();
        if ($this->email_confirmed_at === null) {
            $this->forceFill(['email_confirmed_at' => now()])->save();
        }
    }

    /** Takes away one shared site. Someone who was only a guest has nothing left to sign in to after the last one. */
    public function loseAccessTo(Site $site): void
    {
        $this->invitedSites()->detach($site->id);
        $this->deleteIfNothingLeft();
    }

    public function deleteIfNothingLeft(): void
    {
        if ($this->account_id === null && ! $this->invitedSites()->exists()) {
            $this->delete();
            DB::table('sessions')->where('user_id', $this->id)->delete();
        }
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
