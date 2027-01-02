{{-- A new goal, or a change to one that is a page. --}}
@php($type = old('type', 'page'))
<x-app :title="$goal ? 'Endre målet' : 'Nytt mål'" :site="$site">
    <div class="head"><div>
        <x-back href="{{ $goal ? route('goals', ['site' => $site, 'goal' => $goal->name]) : route('goals', $site) }}">{{ $goal ? App\Support\Format::action($goal->name) : 'Alle mål' }}</x-back>
        <h1>{{ $goal ? 'Endre målet' : 'Nytt mål' }}</h1>
        @unless ($goal)<p>Et mål er noe du vil at de besøkende skal gjøre. Du ser hvor mange som når det, og hvordan de kom dit.</p>@endunless
    </div></div>
    @if (! $goal || $goal->isPage())
    <section class="card narrow">
        <form class="stack goal-form" method="post" action="{{ $goal ? route('goals.update', [$site, $goal]) : route('goals.store', $site) }}">
            @csrf
            @if ($goal)
                @method('patch')
            @else
                <fieldset>
                    <legend>Når er målet nådd?</legend>
                    <label class="check"><input type="radio" name="type" value="page" @checked($type !== 'event')><span>Noen åpner en bestemt side<br><span class="small muted">For eksempel takkesiden etter en bestilling. Du trenger ikke endre nettsiden.</span></span></label>
                    <label class="check"><input type="radio" name="type" value="event" @checked($type === 'event')><span>Nettsiden melder fra om en hendelse<br><span class="small muted">For eksempel et trykk på en knapp du har merket.</span></span></label>
                </fieldset>
            @endif
            <div class="stack for-page">
                <x-field name="pattern" label="Adressen til siden" :value="$goal?->pattern" placeholder="/takk" list="known-pages" maxlength="500" autocomplete="off" spellcheck="false"
                    hint="Bruk * for flere sider: /bestilling/* gjelder alt under /bestilling." />
                <x-field name="name" label="Navn på målet" :value="$goal?->name" placeholder="Bestilte befaring" maxlength="100" autocomplete="off" hint="Skriv hva den besøkende gjorde." />
                @php($isLead = (bool) old('is_lead', $goal->is_lead ?? true))
                <fieldset>
                    <legend>Er dette en henvendelse?</legend>
                    <label class="check"><input type="radio" name="is_lead" value="1" @checked($isLead)><span>Ja, tell det som et kundevink<br><span class="small muted">Da er det med i kundevinktallet på dashbordet og i mandagsmailen.</span></span></label>
                    <label class="check"><input type="radio" name="is_lead" value="0" @checked(! $isLead)><span>Nei, bare vis det under Mål<br><span class="small muted">For eksempel når noen leser prissiden.</span></span></label>
                    @error('is_lead')<p class="error">{{ $message }}</p>@enderror
                </fieldset>
                <p class="small muted">Kommer de til siden ved å sende et skjema? Skjemaet telles allerede som «Sendte skjema». Teller målet også som kundevink, blir det to. <a href="{{ route('help.article', ['events', 'goals']) }}#counted-twice">Slik unngår du det</a></p>
                <datalist id="known-pages">@foreach ($pages as $path)<option value="{{ $path }}"></option>@endforeach</datalist>
            </div>
            @unless ($goal)
                <div class="stack for-event">
                    <x-field name="event" label="Navnet på hendelsen" list="known-events" maxlength="100" autocomplete="off"
                        :hint="$events->isEmpty() ? 'Skriv navnet akkurat slik det står i koden på nettsiden.' : 'Velg en vi har sett, eller skriv navnet akkurat slik det står i koden på nettsiden.'" />
                    <p class="small muted">Koden på nettsiden avgjør om hendelsen er et kundevink. Målet endrer ikke det.</p>
                    <p class="small muted"><a href="{{ route('help.article', ['events', 'mark-your-own']) }}">Slik merker du en knapp, en lenke eller et skjema</a></p>
                    <datalist id="known-events">@foreach ($events as $event)<option value="{{ App\Support\Format::action($event->name) }}"></option>@endforeach</datalist>
                </div>
            @endunless
            <div class="controls"><button class="btn">{{ $goal ? 'Lagre endringene' : 'Lagre målet' }}</button></div>
            <p class="small muted">Vi teller også de siste {{ config('product.retention_days') }} dagene{{ $goal ? ' på nytt. Eldre tall blir stående' : '' }}.</p>
        </form>
    </section>
    @endif
    @if ($goal)
        <section class="card narrow">
            <h2>Slett målet</h2>
            @if ($usedIn->isNotEmpty())
                <p>Målet er et steg i @foreach ($usedIn as $funnel)<a href="{{ route('funnels.edit', [$site, $funnel]) }}">{{ $funnel->name }}</a>{{ $loop->last ? '' : ($loop->remaining === 1 ? ' og ' : ', ') }}@endforeach. Fjern det derfra først.</p>
            @else
                @if ($goal->isPage())<p>Tallene for dette målet forsvinner for de siste {{ config('product.retention_days') }} dagene. Besøkene blir stående.</p>@else<p>Hendelsen telles som før, også som kundevink hvis koden på nettsiden sier det. Er den et kundevink, blir den stående i lista over mål.</p>@endif
                <form method="post" action="{{ route('goals.destroy', [$site, $goal]) }}">@csrf @method('delete')<button class="btn danger">Slett «{{ App\Support\Format::action($goal->name) }}»</button></form>
            @endif
        </section>
    @endif
</x-app>
