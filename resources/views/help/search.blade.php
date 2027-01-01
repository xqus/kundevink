<x-help :title="($query === '' ? 'Søk' : 'Søk etter «'.$query.'»').' · Hjelp'" :index="false" :sections="$sections" :query="$query" current="search">
    <main id="content" class="help-article" tabindex="-1">
        <nav class="help-crumbs" aria-label="Du er her"><a href="{{ route('help') }}">Hjelp</a><span aria-hidden="true">/</span><span>Søk</span></nav>
        <h1>{{ $query === '' ? 'Søk i hjelpen' : 'Treff på «'.$query.'»' }}</h1>
        @if ($query === '')
            <p class="help-lead">Skriv det du lurer på i søkefeltet øverst.</p>
        @elseif ($results === [])
            <p class="help-lead">Ingen artikler har alle ordene. Prøv færre ord, eller et annet ord for det samme.</p>
            <p><a href="{{ route('help') }}">Se alle emnene</a></p>
        @else
            <p class="help-lead" role="status">{{ count($results) }} {{ count($results) === 1 ? 'artikkel' : 'artikler' }}</p>
            <ul class="help-hits">
                @foreach ($results as $result)
                    <li><a href="{{ $result['u'] }}"><span class="small muted">{{ $result['s'] }}</span><strong>{{ $result['t'] }}</strong><span>{{ $result['d'] }}</span></a></li>
                @endforeach
            </ul>
        @endif
    </main>
    <div class="help-toc"></div>
</x-help>
