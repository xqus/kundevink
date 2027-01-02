<x-site-settings title="Nettstedet" :site="$site">
    <form class="card" id="site" method="post" action="{{ route('settings.update', $site) }}">
        @csrf @method('patch')
        <h2>Nettstedet</h2>
        <div class="row narrow"><x-field name="name" label="Navn" :value="$site->name" required /><x-field name="domain" label="Nettadresse" :value="$site->host" required /></div>
        <div class="row narrow"><x-timezone-field :value="$site->timezone">Bestemmer når en dag begynner, og når mandagsmailen kommer. Besøk som alt er telt, blir stående på den dagen og timen de har.</x-timezone-field></div>
        <div><button class="btn">Lagre endringer</button></div>
    </form>

    <details class="card" @if ($errors->has('confirm')) open @endif>
        <summary><strong>Slett nettstedet</strong></summary>
        <form class="stack narrow" method="post" action="{{ route('settings.destroy', $site) }}" style="padding-top: 12px">
            @csrf @method('delete')
            <p>Alle tall, mottakere og tilganger for {{ $site->host }} slettes for godt. Dette kan ikke angres.</p>
            <x-field name="confirm" label="Skriv {{ $site->host }} for å bekrefte" required autocomplete="off" />
            <div><button class="btn danger">Slett nettstedet og alle tallene</button></div>
        </form>
    </details>

    {{-- All the settings used to be on this page. Older links to a part of it, as in "#share", go on from resources/js/app.js. --}}
    <template data-moved-anchors="{{ json_encode([
        'actions' => route('settings.leads', $site),
        'google' => route('settings.google', $site),
        'share' => route('settings.sharing', $site),
        'clients' => route('settings.sharing', $site).'#clients',
        'public' => route('settings.public', $site),
    ]) }}"></template>
</x-site-settings>
