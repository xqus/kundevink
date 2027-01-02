@php
    use App\Models\InvoicePlan;

    $date = fn ($day, $format = 'D. MMMM YYYY') => $day->copy()->locale('nb')->isoFormat($format);
    $state = old('state', $plan->state);
@endphp
<x-app :title="$account->name">
    <div class="head">
        <div><x-back href="{{ route('admin') }}">Alle kundekontoer</x-back><h1>{{ $account->name }}</h1>
            <p>Startet {{ $date($account->created_at) }}. {{ $account->sites->count() === 1 ? '1 nettsted' : num($account->sites->count()).' nettsteder' }}{{ $account->hasWhiteLabel() ? ' og whitelabel' : '' }}. Koster nå {{ num($price) }} kr i måneden.</p></div>
    </div>

    @if ($plan->state !== InvoicePlan::FREE)
        <form class="card" method="post" action="{{ route('admin.account.payment', $account) }}">
            @csrf @method('patch')
            <h2>Betaling</h2>
            @if ($plan->closed_at)
                <p><span class="status silent">Stengt siden {{ $date($plan->closed_at) }}</span></p>
                <p class="muted">Dashbordet og mandagsmailen er stengt, men besøkene telles. Gjester får bare vite at dashbordet ikke er tilgjengelig.</p>
                <div class="controls"><button class="btn" name="payment" value="paid">Merk som betalt og åpne</button><button class="btn outline" name="payment" value="unpaid">Åpne, men fortsatt ikke betalt</button></div>
            @elseif ($plan->unpaid_since)
                <p><span class="status silent">Ikke betalt siden {{ $date($plan->unpaid_since) }}</span></p>
                <p class="muted">De som er på kontoen, ser en vennlig beskjed i dashbordet. Gjester ser ingenting. Stenger du kontoen, stopper dashbordet og mandagsmailen til du merker den som betalt. Etter vilkårene kan du stenge 14 dager etter at du har minnet kunden på fakturaen.</p>
                <div class="controls"><button class="btn" name="payment" value="paid">Merk som betalt</button><button class="btn danger" name="payment" value="closed">Steng dashbordet</button></div>
            @else
                <p class="muted">Ingenting er merket. Merker du kontoen som ikke betalt, ser de som er på kontoen, en vennlig beskjed i dashbordet. Ingenting stenges.</p>
                <div><button class="btn outline" name="payment" value="unpaid">Merk som ikke betalt</button></div>
            @endif
        </form>
    @endif

    <form class="card" method="post" action="{{ route('admin.account.update', $account) }}">
        @csrf @method('patch')
        <h2>Faktura</h2>
        <fieldset class="stack">
            <legend>Skal kontoen faktureres?</legend>
            <label class="check"><input type="radio" name="state" value="" @checked(! $state)><span>Ikke bestemt<br><span class="small muted">Står under «Følg opp» i oversikten hvis den skulle ha betalt.</span></span></label>
            <label class="check"><input type="radio" name="state" value="on" @checked($state === InvoicePlan::ON)><span>Faktureres<br><span class="small muted">Tidligst fra {{ $date($firstMonth, 'MMMM YYYY') }}, etter de gratis ukene.</span></span></label>
            <label class="check"><input type="radio" name="state" value="free" @checked($state === InvoicePlan::FREE)><span>Gratis for alltid<br><span class="small muted">Er aldri med i oversikten, uansett nettsteder, besøk og whitelabel.</span></span></label>
        </fieldset>
        <div class="row narrow">
            <x-field name="next_invoice" type="month" label="Neste faktura gjelder fra" :value="$plan->next_invoice?->format('Y-m')" hint="Tomt gir den første måneden etter de gratis ukene." />
            <x-field name="months_per_invoice" type="number" label="Måneder per faktura" :value="$plan->months_per_invoice" min="1" max="12" hint="12 gir én faktura i året." required />
        </div>
        <h3>Avtalt pris</h3>
        <p class="muted">La feltene stå tomme for vanlig pris. Kunden ser ikke dette.</p>
        <div class="row narrow">
            <x-field name="agreed_price" type="number" label="Kroner i måneden for hele kontoen" :value="$plan->agreed_price" min="0" />
            <x-field name="agreed_through" type="month" label="Til og med" :value="$plan->agreed_through?->format('Y-m')" />
            <x-field name="agreed_sites" type="number" label="Gjelder opptil antall nettsteder" :value="$plan->agreed_sites" min="1" />
        </div>
        <h3>Fakturaopplysninger</h3>
        <p class="muted">Kunden kan endre disse selv på kontosiden.</p>
        <div class="stack narrow"><x-invoice-fields :plan="$plan" :name="$account->name" /></div>
        <div><button class="btn">Lagre</button></div>
    </form>

    <section class="card">
        <h2>Hvem og hva</h2>
        <p>{{ $account->users->pluck('email')->implode(', ') ?: 'Ingen brukere' }}</p>
        <p>{{ $account->sites->pluck('host')->implode(', ') ?: 'Ingen nettsteder' }}</p>
    </section>
</x-app>
