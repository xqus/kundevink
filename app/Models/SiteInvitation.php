<?php

namespace App\Models;

use App\Notifications\InvitedToSite;
use App\Support\MailProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * An offer to see one site. The link is only ever sent to the address, and never shown to the one who invites:
 * with it they could answer for someone else, or find out whether the address has a user.
 */
class SiteInvitation extends Model
{
    public const DAYS = 7;

    /** Unanswered invitations are deleted after this. */
    public const KEPT_DAYS = 30;

    protected $fillable = ['name', 'email', 'wants_report'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return ['wants_report' => 'boolean', 'sent_at' => 'datetime'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->where('sent_at', '>', now()->subDays(self::DAYS));
    }

    public static function findByToken(string $token): ?self
    {
        return self::query()->open()->with('site.account')->firstWhere('token', hash('sha256', $token));
    }

    public function isExpired(): bool
    {
        return $this->sent_at->lte(now()->subDays(self::DAYS));
    }

    public function isFor(User $user): bool
    {
        return $user->email === $this->email;
    }

    /** Sends a new link, which replaces the one before. False when the email did not go out. */
    public function send(): bool
    {
        $token = Str::random(48);
        $this->forceFill(['token' => hash('sha256', $token), 'sent_at' => now()])->save();

        try {
            Notification::route('mail', $this->email)->notify(new InvitedToSite($this, $token));
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        return ! MailProvider::isMissing();
    }

    /** The invitation is gone afterwards, so it can only be used once. */
    public function accept(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->invitedSites()->syncWithoutDetaching([$this->site_id]);
            if ($this->wants_report) {
                $this->site->recipients()->firstOrCreate(['email' => $this->email], ['name' => $user->name]);
            }
            $this->delete();
        });
    }
}
