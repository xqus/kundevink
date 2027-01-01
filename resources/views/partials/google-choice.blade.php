{{-- Opens by itself after the owner has been to Google, or wants to pick another property. --}}
@php($account = $google->google_email ?: 'Google-kontoen')
<dialog class="modal" id="google-valg" aria-labelledby="google-valg-tittel" data-modal open>
    <div class="map-head">
        <h2 id="google-valg-tittel" tabindex="-1" autofocus>{{ $choice['connected'] ? 'Google er koblet til' : 'Velg nettsted' }}</h2>
        <form method="dialog" class="end"><button class="btn plain" aria-label="Lukk"><x-icon name="close" /></button></form>
    </div>
    @if ($choice['properties'] === [])
        <p>{{ $account }} har ingen nettsteder i Search Console. Legg til {{ $site->host }} der først, eller bruk en annen Google-konto.</p>
        <ul class="links"><li><a href="{{ route('help.article', ['dashboard', 'search-terms']) }}#er-ikke-nettstedet-i-search-console">Slik legger du til nettstedet hos Google</a></li></ul>
        <form method="post" action="{{ route('search.connect', $site) }}">@csrf<button class="btn">Bruk en annen Google-konto</button></form>
    @else
        @if ($choice['connected'])<p><span class="status">Vi har lesetilgang med {{ $account }}.</span></p>@endif
        <form class="stack" method="post" action="{{ route('search.update', $site) }}">
            @csrf @method('put')
            <div class="field"><label for="property">Hvilket nettsted skal søkeordene for {{ $site->host }} hentes fra?</label>
                <select id="property" name="property" required>
                    @if ($choice['selected'] === null)<option value="">Velg et nettsted</option>@endif
                    @foreach ($choice['properties'] as $property)
                        <option value="{{ $property }}" @selected($property === $choice['selected'])>{{ App\Models\SearchConnection::propertyName($property) }}</option>
                    @endforeach
                </select></div>
            @if ($google->property)<p class="muted small">Velger du et annet enn før, hentes alle søkeordene på nytt.</p>@endif
            <div><button class="btn">Hent søkeordene</button></div>
        </form>
    @endif
</dialog>
