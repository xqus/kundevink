<?php

namespace App\Reports;

use App\Models\Account;
use App\Models\InvoicePlan;
use App\Stats\Dimension;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The invoices we have to make by hand in a month, and the accounts someone must decide about.
 *
 * @phpstan-type Invoice array{plan: InvoicePlan, to: string, details: list<string>, missing: list<string>, period: string, lines: list<array{text: string, amount: int}>, sites: string, amount: int, isFirst: bool, notes: list<string>}
 */
class InvoiceOverview
{
    /** @var list<Invoice> */
    public array $invoices = [];

    /** @var list<array{name: string, text: string}> Accounts that get their first invoice next month. */
    public array $starting = [];

    /** @var list<array{name: string, text: string, url: string}> */
    public array $followUps = [];

    /** @var list<array{name: string, text: string, url: string}> */
    public array $unpaid = [];

    /** @var array<int, string> The next month to invoice, by plan, once this overview is sent. */
    private array $next = [];

    /** @var array<int, list<int>> Visitors in each of the last two whole months, by site. */
    private array $visitors = [];

    public function __construct(public Carbon $month)
    {
        if (in_array(null, [config('product.prices.site'), config('product.prices.extra_site'), config('product.prices.white_label'), config('product.prices.free_visitors')], true)) {
            throw new RuntimeException('Prices are missing in config/product.php.');
        }
        $this->countVisitors();

        $accounts = Account::with(['invoicePlan', 'sites' => fn ($query) => $query->orderBy('name')])->orderBy('name')->get();
        foreach ($accounts as $account) {
            $plan = $account->invoicePlan;
            if ($plan?->unpaid_since) {
                $this->unpaid[] = ['name' => $account->name, 'text' => 'Siden '.$plan->unpaid_since->locale('nb')->isoFormat('D. MMMM YYYY').($plan->closed_at ? '. Kontoen er stengt.' : '.'), 'url' => route('admin.account', $account)];
            }
            match ($plan?->state) {
                InvoicePlan::FREE => null,
                InvoicePlan::ON => $this->addInvoiced($account, $plan),
                default => $this->addUndecided($account),
            };
        }
    }

    /** The month the next overview is about. Later months wait for their own 1st. */
    public static function nextMonth(): Carbon
    {
        $month = Carbon::parse(now(config('product.timezone'))->format('Y-m-01'));

        return self::isDone($month) ? $month->addMonth() : $month;
    }

    public static function isDone(Carbon $month): bool
    {
        return DB::table('invoice_overviews')->where('month', $month->toDateString())->exists();
    }

    /** Remember that the month is done, and which month each account pays for next. */
    public function markAsDone(): void
    {
        DB::table('invoice_overviews')->insert(['month' => $this->month->toDateString()]);
        foreach ($this->next as $plan => $next) {
            InvoicePlan::whereKey($plan)->update(['next_invoice' => $next]);
        }
    }

    public function isEmpty(): bool
    {
        return ! $this->invoices && ! $this->starting && ! $this->followUps && ! $this->unpaid;
    }

    public function total(): int
    {
        return array_sum(array_column($this->invoices, 'amount'));
    }

    public function monthName(): string
    {
        return self::name($this->month, 'MMMM');
    }

    public function subject(): string
    {
        $count = count($this->invoices);

        return match ($count) {
            0 => "Ingen fakturaer å lage i {$this->monthName()}",
            1 => "1 faktura å lage i {$this->monthName()}: ".num($this->total()).' kr',
            default => "{$count} fakturaer å lage i {$this->monthName()}: ".num($this->total()).' kr',
        };
    }

    private function addInvoiced(Account $account, InvoicePlan $plan): void
    {
        $nextMonth = $this->month->copy()->addMonth();
        $sites = $account->sites->count();
        $notes = $this->notes($account, $plan);

        $from = $plan->next_invoice->copy();
        $invoiced = false;
        // More than one round only when a month was missed, or when the first month was set back in time.
        while ($from->lte($this->month)) {
            $to = $from->copy()->addMonths($plan->months_per_invoice - 1);
            $lines = $this->lines($account, $plan, $from);
            if ($amount = array_sum(array_column($lines, 'amount'))) {
                $this->invoices[] = [
                    'plan' => $plan,
                    'to' => $plan->name ?: $account->name,
                    'details' => array_values(array_filter([$plan->org_number ? 'Org.nr. '.$plan->org_number : null, $plan->email, $plan->address, $plan->reference ? 'Merkes: '.$plan->reference : null])),
                    'missing' => array_keys(array_filter(['organisasjonsnummer' => ! $plan->org_number, 'e-post eller adresse for faktura' => ! $plan->email && ! $plan->address])),
                    'period' => self::period($from, $to),
                    'lines' => $lines,
                    'sites' => $account->sites->take(10)->pluck('host')->implode(', ').($sites > 10 ? ' og '.($sites - 10).' til' : ''),
                    'amount' => $amount,
                    'isFirst' => $plan->first_invoice?->equalTo($from) ?? false,
                    'notes' => $invoiced ? [] : $notes,
                ];
                $invoiced = true;
            }
            $from->addMonths($plan->months_per_invoice);
        }
        $this->next[$plan->id] = $from->toDateString();

        if ($plan->first_invoice?->equalTo($nextMonth) && $from->equalTo($nextMonth)) {
            $amount = array_sum(array_column($this->lines($account, $plan, $nextMonth), 'amount'));
            $this->starting[] = ['name' => $account->name, 'text' => num($amount).' kr for '.self::period($nextMonth, $nextMonth->copy()->addMonths($plan->months_per_invoice - 1))];
        }
        if (! $invoiced) {
            foreach ($notes as $note) {
                $this->followUps[] = ['name' => $account->name, 'text' => $note, 'url' => route('admin.account', $account)];
            }
        }
    }

    /** Kroner in the given month, for the page with all accounts. Zero when it is free. */
    public function monthlyPrice(Account $account): int
    {
        $plan = $account->invoicePlan;
        if ($plan?->state === InvoicePlan::FREE) {
            return 0;
        }
        if ($plan?->hasAgreedPrice($this->month)) {
            return $plan->agreed_price;
        }
        $isFree = $account->sites->count() === 1 && ! $account->hasWhiteLabel() && ! $plan?->isOn() && ! $this->hasOutgrownFree($account);

        return $isFree ? 0 : array_sum(array_column($this->normalLines($account, 1), 'amount'));
    }

    /** Someone who should pay by now, or soon, but where nobody has said so. They are never counted as an invoice. */
    private function addUndecided(Account $account): void
    {
        $sites = $account->sites->count();
        $reason = match (true) {
            $sites > 1 && $account->hasWhiteLabel() => "{$sites} nettsteder og whitelabel",
            $sites > 1 => "{$sites} nettsteder",
            $sites === 1 && $account->hasWhiteLabel() => 'Ett nettsted med whitelabel',
            $sites === 1 && $this->hasOutgrownFree($account) => 'Over '.num(config('product.prices.free_visitors')).' besøkende to måneder på rad ('.$this->visitorText($account).')',
            default => null,
        };
        if (! $reason) {
            return;
        }
        $price = array_sum(array_column($this->normalLines($account, 1), 'amount'));
        $first = self::name(max(InvoicePlan::firstMonth($account), $this->month), 'MMMM YYYY');
        $this->followUps[] = [
            'name' => $account->name,
            'text' => "{$reason}. Blir ".num($price)." kr i måneden, tidligst fra {$first}. Er ikke satt opp for faktura.",
            'url' => route('admin.account', $account),
        ];
    }

    /** @return list<string> */
    private function notes(Account $account, InvoicePlan $plan): array
    {
        $notes = [];
        $sites = $account->sites->count();
        if (! $sites) {
            $notes[] = 'Har ingen nettsteder lenger. Skal kontoen fortsatt faktureres?';
        }
        if ($plan->agreed_price !== null && $plan->agreed_through) {
            $normal = num(array_sum(array_column($this->normalLines($account, 1), 'amount')));
            if ($plan->agreed_through->betweenIncluded($this->month, $this->month->copy()->addMonth())) {
                $notes[] = 'Avtalt pris gjelder til og med '.self::name($plan->agreed_through, 'MMMM YYYY').". Etter det er prisen {$normal} kr i måneden.";
            } elseif ($plan->agreed_through->copy()->addMonth()->equalTo($this->month)) {
                $notes[] = "Avtalt pris er over. Nå er prisen {$normal} kr i måneden.";
            }
        }
        if (! $plan->hasAgreedPrice($this->month)) {
            if ($sites === 1 && $account->hasWhiteLabel() && $this->hasOutgrownFree($account)) {
                $notes[] = 'Nettstedet har hatt over '.num(config('product.prices.free_visitors')).' besøkende to måneder på rad ('.$this->visitorText($account).'), så det er ikke lenger gratis. Sjekk at kunden har sagt ja til '.num(config('product.prices.site')).' kr mer i måneden.';
            } elseif ($sites === 1 && ! $account->hasWhiteLabel() && $this->isUnderFree($account)) {
                $notes[] = 'Har hatt høyst '.num(config('product.prices.free_visitors')).' besøkende to måneder på rad ('.$this->visitorText($account).'). Regnes nettstedet som gratis, blir det '.num(config('product.prices.site')).' kr mindre i måneden.';
            }
        } elseif ($plan->agreed_sites && $sites > $plan->agreed_sites) {
            $notes[] = "Har {$sites} nettsteder. Den avtalte prisen gjelder opptil {$plan->agreed_sites}.";
        }

        return $notes;
    }

    /** @return list<array{text: string, amount: int}> */
    private function lines(Account $account, InvoicePlan $plan, Carbon $from): array
    {
        $agreed = 0;
        for ($i = 0; $i < $plan->months_per_invoice; $i++) {
            $agreed += (int) $plan->hasAgreedPrice($from->copy()->addMonths($i));
        }
        $lines = $this->normalLines($account, $plan->months_per_invoice - $agreed);
        if ($agreed) {
            $sites = $account->sites->count();
            $what = ($sites === 1 ? '1 nettsted' : "{$sites} nettsteder").($account->hasWhiteLabel() ? ' og whitelabel' : '');
            array_unshift($lines, ['text' => "{$what}, avtalt pris".self::times($agreed, $plan->agreed_price), 'amount' => $agreed * $plan->agreed_price]);
        }

        return $lines;
    }

    /** @return list<array{text: string, amount: int}> */
    private function normalLines(Account $account, int $months): array
    {
        $sites = $account->sites->count();
        if (! $sites || ! $months) {
            return [];
        }
        $prices = config('product.prices');
        $extra = $sites - 1;
        $rows = [$this->hasFreeSite($account) ? ['1 nettsted, gratis', 0] : [$extra ? 'Første nettsted' : '1 nettsted', $prices['site']]];
        if ($extra) {
            $rows[] = [($extra === 1 ? '1 ekstra nettsted' : "{$extra} ekstra nettsteder à ".num($prices['extra_site']).' kr'), $extra * $prices['extra_site']];
        }
        if ($account->hasWhiteLabel()) {
            $rows[] = ['Whitelabel', $prices['white_label']];
        }

        return array_map(fn (array $row): array => ['text' => $row[0].self::times($months, $row[1]), 'amount' => $months * $row[1]], $rows);
    }

    private static function times(int $months, int $price): string
    {
        return $months > 1 ? ", {$months} måneder à ".num($price).' kr' : '';
    }

    /**
     * With white label and one small site, only white label costs anything.
     * A paying account without it is invoiced as agreed, and the small number of visitors is pointed out.
     */
    private function hasFreeSite(Account $account): bool
    {
        return $account->hasWhiteLabel() && $account->sites->count() === 1 && ! $this->hasOutgrownFree($account);
    }

    private function countVisitors(): void
    {
        foreach ([2, 1] as $ago) {
            $from = $this->month->copy()->subMonths($ago);
            // The same number as on the dashboard: visitors per day, added up.
            $counts = DB::table('daily_stats')->where('dimension', Dimension::TOTAL)
                ->whereBetween('day', [$from->toDateString(), $from->copy()->endOfMonth()->toDateString()])
                ->groupBy('site_id')->selectRaw('site_id, sum(visitors) as visitors')->pluck('visitors', 'site_id');
            foreach ($counts as $site => $visitors) {
                $this->visitors[$site] ??= [0, 0];
                $this->visitors[$site][2 - $ago] = (int) $visitors;
            }
        }
    }

    /** @return array{int, int} */
    private function visitorsOfFirstSite(Account $account): array
    {
        return $this->visitors[$account->sites->first()->id] ?? [0, 0];
    }

    private function hasOutgrownFree(Account $account): bool
    {
        return min($this->visitorsOfFirstSite($account)) > config('product.prices.free_visitors');
    }

    private function isUnderFree(Account $account): bool
    {
        return max($this->visitorsOfFirstSite($account)) <= config('product.prices.free_visitors');
    }

    private function visitorText(Account $account): string
    {
        [$before, $last] = $this->visitorsOfFirstSite($account);

        return num($before).' i '.self::name($this->month->copy()->subMonths(2), 'MMMM').', '.num($last).' i '.self::name($this->month->copy()->subMonth(), 'MMMM');
    }

    private static function period(Carbon $from, Carbon $to): string
    {
        return match (true) {
            $from->equalTo($to) => self::name($from, 'MMMM YYYY'),
            $from->isSameYear($to) => self::name($from, 'MMMM').'–'.self::name($to, 'MMMM YYYY'),
            default => self::name($from, 'MMMM YYYY').'–'.self::name($to, 'MMMM YYYY'),
        };
    }

    private static function name(Carbon $month, string $format): string
    {
        return $month->copy()->locale('nb')->isoFormat($format);
    }
}
