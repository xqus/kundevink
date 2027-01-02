<x-site-settings title="Offentlig statistikk" :site="$site">
    <form class="card" id="public" method="post" action="{{ route('settings.publish', $site) }}">
        @csrf @method('put')
        <h2>Offentlig statistikk</h2>
        <p>En egen side som hvem som helst kan åpne, med bare det du krysser av her. Enkeltbesøk vises aldri.</p>
        <label class="check"><input type="checkbox" name="is_public" value="1" @checked($site->is_public)><span><strong>Vis en offentlig side for {{ $site->host }}</strong></span></label>
        @if ($site->is_public)<x-code :code="route('public', $site->public_id)" /><p><a href="{{ route('public', $site->public_id) }}">Åpne siden</a></p>@endif
        <fieldset class="stack">
            <legend>Dette vises</legend>
            <label class="check"><input type="checkbox" checked disabled><span>Besøkende (alltid med)</span></label>
            @foreach (App\Stats\PublicParts::ALL as $part => [$label])
                <label class="check"><input type="checkbox" name="parts[]" value="{{ $part }}" @checked(in_array($part, $publicParts, true))><span>{{ $label }}</span></label>
            @endforeach
        </fieldset>
        <p class="muted small">Sider og henvisere kan røpe adresser du ikke har lenket til. Rader med færre enn {{ App\Stats\PublicParts::MIN_VISITORS }} besøkende blir ikke med.</p>
        <div><button class="btn">Lagre</button></div>
    </form>
</x-site-settings>
