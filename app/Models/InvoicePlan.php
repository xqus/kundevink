<?php

namespace App\Models;

use App\Reports\InvoiceOverview;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** How we invoice an account. Without a plan, or without a state, nobody has decided yet. */
class InvoicePlan extends Model
{
    public const ON = 'on';

    /** Free for good. */
    public const FREE = 'free';

    /** Everyone gets at least this many days for free. The first invoice is for the first whole month after that. */
    public const FREE_DAYS = 21;

    protected $fillable = [
        'state', 'name', 'org_number', 'email', 'address', 'reference', 'first_invoice', 'next_invoice',
        'months_per_invoice', 'agreed_price', 'agreed_through', 'agreed_sites',
        'unpaid_since', 'closed_at',
    ];

    protected $attributes = ['months_per_invoice' => 1];

    protected function casts(): array
    {
        return ['first_invoice' => 'date', 'next_invoice' => 'date', 'agreed_through' => 'date', 'unpaid_since' => 'date', 'closed_at' => 'datetime'];
    }

    /**
     * Who the invoice goes to, as typed by the account or by us. The fields start with "invoice_", since the name and email of the account are on the same page.
     *
     * @return array<string, ?string>
     */
    public static function validDetails(Request $request): array
    {
        $number = preg_replace('/\s+/', '', $request->string('invoice_org_number')->toString());
        $request->merge(['invoice_org_number' => $number === '' ? null : $number]);
        $data = $request->validate([
            'invoice_name' => 'nullable|string|max:255',
            'invoice_org_number' => ['nullable', 'regex:/^\d{9}$/'],
            'invoice_email' => 'nullable|email|max:255',
            'invoice_address' => 'nullable|string|max:255',
            'invoice_reference' => 'nullable|string|max:255',
        ], ['invoice_org_number.regex' => 'Et organisasjonsnummer har ni siffer.'], ['invoice_email' => 'e-post']);

        return [
            'name' => $data['invoice_name'] ?? null,
            'org_number' => $number === '' ? null : implode(' ', str_split($number, 3)),
            'email' => $data['invoice_email'] ?? null,
            'address' => $data['invoice_address'] ?? null,
            'reference' => $data['invoice_reference'] ?? null,
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** Changes whether the account is invoiced. Time that was free, or that nobody had decided about, is never invoiced afterwards. */
    public function choose(?string $state): void
    {
        if ($state === $this->state) {
            return;
        }
        $next = $state === self::ON ? max(self::firstMonth($this->account), InvoiceOverview::nextMonth()) : null;
        $this->fill(['state' => $state, 'first_invoice' => $next, 'next_invoice' => $next]);
        if ($state === self::FREE) {
            $this->fill(['unpaid_since' => null, 'closed_at' => null]);
        }
    }

    public function isOn(): bool
    {
        return $this->state === self::ON;
    }

    public function hasAgreedPrice(Carbon $month): bool
    {
        return $this->agreed_price !== null && ($this->agreed_through === null || $month->lte($this->agreed_through));
    }

    /** The first month an account can pay for. */
    public static function firstMonth(Account $account): Carbon
    {
        $free = Carbon::parse($account->created_at->copy()->timezone(config('product.timezone'))->toDateString())->addDays(self::FREE_DAYS);

        return $free->day === 1 ? $free : $free->startOfMonth()->addMonth();
    }
}
