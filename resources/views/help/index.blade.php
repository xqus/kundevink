@php
    $link = fn (string $section, string $article) => route('help.article', [$section, $article]);
@endphp
<x-help title="Hjelp: nettstatistikk, GDPR, informasjonskapsler og personvern" :data="[['@'.'type' => 'WebSite', 'name' => config('app.name'), 'url' => canonical(route('landing'))]]" :description="'Alt om '.config('app.name').', og om telling av besøk, GDPR, informasjonskapsler og hvordan du beskytter deg på nett.'" :sections="$sections" current="forside">
    <main id="innhold" class="help-front" tabindex="-1">
        <section class="help-hero">
            <div>
                <h1>Hva lurer du <span class="marker">på</span>?</h1>
                <p>Alt om {{ config('app.name') }}, og det du trenger å vite om telling av besøk, GDPR, informasjonskapsler og hvordan du beskytter deg på nett.</p>
                <form class="help-big" role="search" method="get" action="{{ route('help.search') }}" data-help-search="{{ route('help.index') }}">
                    <label class="sr-only" for="hjelp-stort-sok">Søk i hjelpen</label>
                    <x-icon name="search" />
                    <input id="hjelp-stort-sok" name="q" type="search" placeholder="Søk, for eksempel «samtykke» eller «skjema»" autocomplete="off" spellcheck="false" role="combobox" aria-expanded="false" aria-controls="hjelp-store-treff" aria-autocomplete="list" autofocus>
                    <button class="btn">Søk</button>
                    <div class="help-results" id="hjelp-store-treff" role="listbox" aria-label="Treff" hidden></div>
                </form>
                <p class="help-tries">Mye lest:
                    <a class="chip" href="{{ $link('kom-i-gang', 'legg-inn-koden') }}">Legg inn koden</a>
                    <a class="chip" href="{{ $link('kundevink', 'merk-egne') }}">Merk egne kundevink</a>
                    <a class="chip" href="{{ $link('personvern', 'samtykke') }}">Samtykke</a>
                    <a class="chip" href="{{ $link('telling', 'hvorfor-tallene-er-ulike') }}">Hvorfor tallene er ulike</a>
                </p>
            </div>
            {!! App\Help\Library::art('forside') !!}
        </section>

        <section aria-labelledby="start-tittel">
            <h2 id="start-tittel">Ny her? Tre steg, så er du i gang.</h2>
            <div class="help-start">
                <a href="{{ $link('kom-i-gang', 'legg-inn-koden') }}"><strong>Legg inn kodelinjen</strong><span>Én linje i toppen av nettsiden. Tar et par minutter.</span></a>
                <a href="{{ $link('kom-i-gang', 'sjekk-at-det-virker') }}"><strong>Sjekk at det virker</strong><span>Åpne nettsiden, trykk på telefonnummeret, og se det dukke opp.</span></a>
                <a href="{{ $link('dashbordet', 'oversikt') }}"><strong>Les dashbordet</strong><span>En rundtur i tallene, fra kundevink til kilder.</span></a>
            </div>
            <p class="help-also">Er dere et webbyrå? <a href="{{ $link('byra', 'kom-i-gang') }}">Kom i gang med kundenes nettsteder</a>, <a href="{{ $link('byra', 'kolleger') }}">legg til en kollega</a> eller <a href="{{ $link('byra', 'gi-kunden-tilgang') }}">gi kunden tilgang</a>.</p>
        </section>

        <section aria-labelledby="emner-tittel">
            <h2 id="emner-tittel">Alle emnene</h2>
            <div class="help-topics">
                @foreach ($sections as $slug => $section)
                    <article class="help-topic">
                        {!! App\Help\Library::art($section['art']) !!}
                        <h3><a href="{{ route('help.section', $slug) }}">{{ $section['title'] }}</a></h3>
                        <p>{{ $section['summary'] }}</p>
                        <ul>
                            @foreach (array_slice($section['articles'], 0, 4) as $entry)
                                <li><a href="{{ $link($slug, $entry['slug']) }}">{{ $entry['title'] }}</a></li>
                            @endforeach
                            @if (count($section['articles']) > 4)<li class="all"><a href="{{ route('help.section', $slug) }}">Alle {{ count($section['articles']) }} artiklene</a></li>@endif
                        </ul>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="help-deep" aria-labelledby="alle-tittel">
            <div>
                <h2 id="alle-tittel">Ikke bare for dem som bruker {{ config('app.name') }}</h2>
                <p>Mye av hjelpen handler om nettet generelt: hvordan besøk telles, hva reglene sier, og hvordan du selv blir sporet mindre. Den er åpen for alle, uten innlogging og uten informasjonskapsler.</p>
            </div>
            <ul>
                <li><a href="{{ $link('telling', 'slik-virker-nettstatistikk') }}">Slik virker nettstatistikk</a></li>
                <li><a href="{{ $link('personvern', 'ekomloven-og-informasjonskapsler') }}">Ekomloven og informasjonskapsler</a></li>
                <li><a href="{{ $link('beskytt-deg', 'slik-blir-du-sporet') }}">Slik blir du sporet på nett</a></li>
                <li><a href="{{ $link('beskytt-deg', 'rettighetene-dine') }}">Rettighetene dine</a></li>
            </ul>
        </section>
    </main>
</x-help>
