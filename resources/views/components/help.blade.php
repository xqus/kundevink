{{-- The frame around the help section: search at the top, the sections to the left. --}}
@props(['title', 'description' => null, 'sections', 'current' => null, 'query' => '', 'type' => 'website', 'image' => '/images/share.png', 'index' => true, 'data' => []])
{{-- Clients of an agency with white label get no way from here to our front page and our prices. --}}
@php($client = App\Help\Library::forClients())
<x-base :title="$title.' · '.config('app.name')" :description="$description" :canonical="$index ? canonical(url()->current()) : null" :image="$image" :type="$type" :index="$index">
    <x-slot:head>
        @vite(['resources/css/help.css', 'resources/js/help.js'])
        @foreach ($data as $thing)
            <script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org'] + $thing, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
        @endforeach
        {{-- The title of a search holds what the person wrote, so searches are not counted. --}}
        @if ($current !== 'search')<x-own-tracking />@endif
    </x-slot:head>
    <a class="skip" href="#content">Hopp til innholdet</a>
    <div class="help">
        <header class="help-top">
            <div class="help-brand"><x-logo :href="$client ? route('help') : null" /><a class="help-home" href="{{ route('help') }}">Hjelp</a></div>
            <form class="help-search" role="search" method="get" action="{{ route('help.search') }}" data-help-search="{{ route('help.index') }}">
                <label class="sr-only" for="help-search">Søk i hjelpen</label>
                <x-icon name="search" />
                <input id="help-search" name="q" type="search" value="{{ $query }}" placeholder="Søk i hjelpen" autocomplete="off" spellcheck="false" role="combobox" aria-expanded="false" aria-controls="help-results" aria-autocomplete="list">
                <kbd aria-hidden="true">/</kbd>
                <div class="help-results" id="help-results" role="listbox" aria-label="Treff" hidden></div>
            </form>
            <a class="btn outline help-login" href="{{ auth()->check() ? route('home') : route('login') }}">{{ auth()->check() ? 'Til dashbordet' : 'Logg inn' }}</a>
        </header>

        <div class="help-body">
            <div class="help-side">
                <button type="button" class="btn outline help-menu-button" data-help-menu aria-expanded="false" aria-controls="help-menu" hidden><x-icon name="down" />Alle emner</button>
                <nav id="help-menu" aria-label="Hjelp">
                    @foreach ($sections as $slug => $section)
                        <div>
                            <h2>{{ $section['title'] }}</h2>
                            <ul>
                                @foreach ($section['articles'] as $entry)
                                    <li><a href="{{ route('help.article', [$slug, $entry['slug']]) }}" @if ($current === $slug.'/'.$entry['slug']) aria-current="page" @endif>{{ $entry['title'] }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                    <div>
                        <h2>Vilkår og personvern</h2>
                        <ul>
                            @foreach (app(App\Help\Library::class)->documents() as $slug => $document)
                                <li><a href="{{ route($document['route']) }}" @if ($current === $slug) aria-current="page" @endif>{{ $document['title'] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </nav>
            </div>

            {{ $slot }}
        </div>
    </div>
    @unless ($client)<x-site-footer />@endunless
</x-base>
