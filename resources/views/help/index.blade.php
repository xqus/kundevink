@php
    $link = fn (string $section, string $article) => route('help.article', [$section, $article]);
@endphp
<x-help title="Hjelp: nettstatistikk, GDPR, informasjonskapsler og personvern" :data="[['@'.'type' => 'WebSite', 'name' => config('app.name'), 'url' => canonical(route('landing'))]]" :description="'Alt om '.config('app.name').', og om telling av besøk, GDPR, informasjonskapsler og hvordan du beskytter deg på nett.'" :sections="$sections" current="forside">
    <main id="content" class="help-front" tabindex="-1">
        <section class="help-hero">
            <div>
                <h1>Hva lurer du <span class="marker">på</span>?</h1>
                <p>Alt om {{ config('app.name') }}, og det du trenger å vite om telling av besøk, GDPR, informasjonskapsler og hvordan du beskytter deg på nett.</p>
                <form class="help-big" role="search" method="get" action="{{ route('help.search') }}" data-help-search="{{ route('help.index') }}">
                    <label class="sr-only" for="help-big-search">Søk i hjelpen</label>
                    <x-icon name="search" />
                    <input id="help-big-search" name="q" type="search" placeholder="Søk, for eksempel «samtykke» eller «skjema»" autocomplete="off" spellcheck="false" role="combobox" aria-expanded="false" aria-controls="help-big-results" aria-autocomplete="list" autofocus>
                    <button class="btn">Søk</button>
                    <div class="help-results" id="help-big-results" role="listbox" aria-label="Treff" hidden></div>
                </form>
                <p class="help-tries">Mye lest:
                    <a class="chip" href="{{ $link('getting-started', 'install') }}">Legg inn koden</a>
                    <a class="chip" href="{{ $link('events', 'mark-your-own') }}">Merk egne kundevink</a>
                    <a class="chip" href="{{ $link('privacy', 'consent') }}">Samtykke</a>
                    <a class="chip" href="{{ $link('counting-visits', 'why-numbers-differ') }}">Hvorfor tallene er ulike</a>
                </p>
            </div>
            {!! App\Help\Library::art('front-page') !!}
        </section>

        <section aria-labelledby="start-title">
            <h2 id="start-title">Ny her? Tre steg, så er du i gang.</h2>
            <div class="help-start">
                <a href="{{ $link('getting-started', 'install') }}"><strong>Legg inn kodelinjen</strong><span>Én linje i toppen av nettsiden. Tar et par minutter.</span></a>
                <a href="{{ $link('getting-started', 'check-it-works') }}"><strong>Sjekk at det virker</strong><span>Åpne nettsiden, trykk på telefonnummeret, og se det dukke opp.</span></a>
                <a href="{{ $link('dashboard', 'overview') }}"><strong>Les dashbordet</strong><span>En rundtur i tallene, fra kundevink til kilder.</span></a>
            </div>
            <p class="help-also">Er dere et webbyrå? <a href="{{ $link('agencies', 'getting-started') }}">Kom i gang med kundenes nettsteder</a>, <a href="{{ $link('agencies', 'colleagues') }}">legg til en kollega</a> eller <a href="{{ $link('agencies', 'client-access') }}">gi kunden tilgang</a>.</p>
        </section>

        <section aria-labelledby="topics-title">
            <h2 id="topics-title">Alle emnene</h2>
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
            <p class="help-also">Vilkår og personvern hos oss:
                @foreach ($library->documents() as $document)
                    <a href="{{ route($document['route']) }}">{{ $document['title'] }}</a>@unless ($loop->last), @endunless
                @endforeach
            </p>
        </section>

        <section class="help-deep" aria-labelledby="all-title">
            <div>
                <h2 id="all-title">Ikke bare for dem som bruker {{ config('app.name') }}</h2>
                <p>Mye av hjelpen handler om nettet generelt: hvordan besøk telles, hva reglene sier, og hvordan du selv blir sporet mindre. Den er åpen for alle, uten innlogging og uten informasjonskapsler.</p>
            </div>
            <ul>
                <li><a href="{{ $link('counting-visits', 'how-web-analytics-works') }}">Slik virker nettstatistikk</a></li>
                <li><a href="{{ $link('privacy', 'cookie-rules') }}">Ekomloven og informasjonskapsler</a></li>
                <li><a href="{{ $link('protect-yourself', 'how-you-are-tracked') }}">Slik blir du sporet på nett</a></li>
                <li><a href="{{ $link('protect-yourself', 'your-rights') }}">Rettighetene dine</a></li>
            </ul>
        </section>
    </main>
</x-help>
