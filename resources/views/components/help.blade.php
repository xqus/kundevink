{{-- The frame around the help section: search at the top, the sections to the left. --}}
@props(['title', 'description' => null, 'sections', 'current' => null, 'query' => '', 'type' => 'website', 'index' => true, 'data' => []])
<x-base :title="$title.' · '.config('app.name')" :description="$description" :canonical="$index ? canonical(url()->current()) : null" :type="$type" :index="$index">
    <x-slot:head>
        @vite(['resources/css/help.css', 'resources/js/help.js'])
        @foreach ($data as $thing)
            <script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org'] + $thing, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
        @endforeach
        {{-- The title of a search holds what the person wrote, so searches are not counted. --}}
        @if ($current !== 'sok')<x-own-tracking />@endif
    </x-slot:head>
    <a class="skip" href="#innhold">Hopp til innholdet</a>
    <div class="help">
        <header class="help-top">
            <div class="help-brand"><x-logo /><a class="help-home" href="{{ route('help') }}">Hjelp</a></div>
            <form class="help-search" role="search" method="get" action="{{ route('help.search') }}" data-help-search="{{ route('help.index') }}">
                <label class="sr-only" for="hjelp-sok">Søk i hjelpen</label>
                <x-icon name="search" />
                <input id="hjelp-sok" name="q" type="search" value="{{ $query }}" placeholder="Søk i hjelpen" autocomplete="off" spellcheck="false" role="combobox" aria-expanded="false" aria-controls="hjelp-treff" aria-autocomplete="list">
                <kbd aria-hidden="true">/</kbd>
                <div class="help-results" id="hjelp-treff" role="listbox" aria-label="Treff" hidden></div>
            </form>
            <a class="btn outline help-login" href="{{ auth()->check() ? route('home') : route('login') }}">{{ auth()->check() ? 'Til dashbordet' : 'Logg inn' }}</a>
        </header>

        <div class="help-body">
            <div class="help-side">
                <button type="button" class="btn outline help-menu-button" data-help-menu aria-expanded="false" aria-controls="hjelp-meny" hidden><x-icon name="down" />Alle emner</button>
                <nav id="hjelp-meny" aria-label="Hjelp">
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
                </nav>
            </div>

            {{ $slot }}
        </div>

        <footer class="foot help-foot">
            <span>{{ config('app.name') }} er laget i Bergen. Hjelpen er skrevet for å være til nytte også for dem som ikke bruker {{ config('app.name') }}.</span>
            <span><a href="{{ route('landing') }}">Om {{ config('app.name') }}</a> · <a href="{{ route('privacy') }}">Personvern</a>@if (config('kundevink.contact_email')) · <a href="mailto:{{ config('kundevink.contact_email') }}">Kontakt</a>@endif</span>
        </footer>
    </div>
</x-base>
