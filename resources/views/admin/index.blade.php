@php($month = fn ($date) => $date->copy()->locale('nb')->isoFormat('MMMM YYYY'))
<x-app title="Kundekontoer">
    <div class="head">
        <div><h1>Kundekontoer</h1><p>Bare du ser denne siden. Neste oversikt: {{ $overview->subject() }}.</p></div>
        <a class="btn outline" href="{{ route('admin.invoices') }}">Se neste e-post</a>
    </div>
    <section class="card">
        <div style="overflow-x: auto">
            <table class="list">
                <thead><tr><th scope="col">Konto</th><th scope="col" class="num">Nettsteder</th><th scope="col" class="num">Kr i måneden</th><th scope="col">Faktura</th><th scope="col">Betaling</th></tr></thead>
                <tbody>
                    @foreach ($accounts as $account)
                        @php($plan = $account->invoicePlan)
                        <tr>
                            <th scope="row"><a href="{{ route('admin.account', $account) }}">{{ $account->name }}</a><br><span class="small muted">{{ $account->users->sortBy('id')->first()?->email }}</span></th>
                            <td class="num">{{ num($account->sites->count()) }}</td>
                            <td class="num">{{ num($overview->monthlyPrice($account)) }}</td>
                            <td>
                                @if ($plan?->state === App\Models\InvoicePlan::FREE)Gratis for alltid
                                @elseif ($plan?->isOn()){{ $plan->first_invoice?->equalTo($plan->next_invoice) ? 'Første' : 'Neste' }}: {{ $month($plan->next_invoice) }}
                                @else<span class="muted">Ikke bestemt</span>@endif
                            </td>
                            <td>
                                @if ($plan?->closed_at)<span class="status silent">Stengt</span>
                                @elseif ($plan?->unpaid_since)<span class="status silent">Ikke betalt</span>
                                @elseif ($plan?->isOn())<span class="status">I orden</span>
                                @else<span class="muted">–</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-app>
