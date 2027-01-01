<x-app title="Velg nettsted hos Google" :site="$site">
    <div class="head"><div><p style="margin: 0 0 6px"><a href="{{ route('settings', $site) }}#google">Tilbake til innstillingene</a></p><h1>Velg nettsted hos Google</h1></div></div>
    <section class="card">
        @if ($properties === [])
            <p>{{ $connection->google_email ?: 'Google-kontoen' }} har ingen nettsteder i Google Search Console. Legg til {{ $site->host }} der først, eller koble til med en annen Google-konto.</p>
            <ul class="links"><li><a href="{{ route('help.article', ['dashboard', 'search-terms']) }}#er-ikke-nettstedet-i-search-console">Slik legger du til nettstedet hos Google</a></li></ul>
            <form method="post" action="{{ route('search.connect', $site) }}">@csrf<button class="btn outline">Bruk en annen Google-konto</button></form>
        @else
            <p>Dette er nettstedene {{ $connection->google_email ?: 'Google-kontoen' }} har i Search Console. Hvilket av dem hører til {{ $site->host }}?</p>
            <form class="stack narrow" method="post" action="{{ route('search.update', $site) }}">
                @csrf @method('put')
                <div class="field"><label for="property">Nettsted</label>
                    <select id="property" name="property" required>
                        @if ($selected === null)<option value="">Velg et nettsted</option>@endif
                        @foreach ($properties as $property)
                            <option value="{{ $property }}" @selected($property === $selected)>{{ App\Models\SearchConnection::propertyName($property) }}</option>
                        @endforeach
                    </select></div>
                @if ($connection->property)<p class="muted small">Velger du et annet enn før, hentes alle søkeordene på nytt.</p>@endif
                <div><button class="btn">Hent søkeordene</button></div>
            </form>
        @endif
    </section>
</x-app>
