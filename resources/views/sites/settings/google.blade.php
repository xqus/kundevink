<x-site-settings title="Søkeord fra Google" :site="$site">
    <section class="card" id="google">
        <h2>Søkeord fra Google</h2>
        @if (! $google)
            <p>Se hva folk søkte etter da de fant {{ $site->host }} på Google. Tallene hentes fra Google Search Console, så nettstedet må være lagt til der først.</p>
            <form method="post" action="{{ route('search.connect', $site) }}">@csrf<button class="btn outline">Koble til Google</button></form>
            <p class="muted small">Vi får bare lese, ikke endre noe. Ingenting om de besøkende sendes til Google.</p>
        @else
            @if ($google->lost_access_at)
                <p><span class="status silent">Google slipper oss ikke inn lenger. Søkeordene vi har hentet, blir stående.</span></p>
            @elseif ($google->property)
                <p><span class="status">Koblet til{{ $google->google_email ? ' med '.$google->google_email : '' }}. Henter tall for {{ App\Models\SearchConnection::propertyName($google->property) }}.</span></p>
            @else
                <p><span class="status waiting">Koblet til{{ $google->google_email ? ' med '.$google->google_email : '' }}, men du må velge nettsted.</span></p>
            @endif
            <p>Søkeordene vises på dashbordet, også for dem du deler det med. De er aldri med på den offentlige siden.</p>
            <div class="controls">
                @if ($canConnectGoogle)
                    @if ($google->lost_access_at)
                        <form method="post" action="{{ route('search.connect', $site) }}">@csrf<button class="btn">Koble til på nytt</button></form>
                    @else
                        <a class="btn outline" href="{{ route('search.choose', $site) }}">{{ $google->property ? 'Velg et annet nettsted' : 'Velg nettsted' }}</a>
                    @endif
                @endif
                <form method="post" action="{{ route('search.disconnect', $site) }}">@csrf @method('delete')<button class="btn outline">Koble fra og slett søkeordene</button></form>
            </div>
        @endif
        <ul class="links"><li><a href="{{ route('help.article', ['dashboard', 'search-terms']) }}">Slik virker søkeordene, og slik legger du nettstedet til hos Google</a></li></ul>
        @includeWhen($google && session('google_choice'), 'partials.google-choice', ['choice' => session('google_choice')])
    </section>
</x-site-settings>
