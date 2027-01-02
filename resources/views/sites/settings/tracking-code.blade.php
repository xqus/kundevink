<x-site-settings title="Sporingskode" :site="$site">
    <section class="card">
        <h2>Sporingskode</h2>
        @if ($site->first_hit_at)
            <p><span class="status">Sporingen virker. Første besøk kom {{ $site->first_hit_at->timezone($site->timezone)->locale('nb')->isoFormat('D. MMMM YYYY') }}.</span></p>
        @else
            <p><span class="status waiting">Vi har ikke sett noen besøk ennå. Åpne nettsiden etter at koden er lagt inn, og last inn denne siden på nytt.</span></p>
        @endif
        <p>Lim inn linjen i &lt;head&gt; på alle sidene.</p>
        <x-code :code="$site->snippet()" />
        <ul class="links">
            <li><a href="{{ route('help.article', ['getting-started', 'site-builders']) }}">Slik gjør du det i WordPress, Wix, Squarespace og andre</a></li>
            @unless ($site->first_hit_at)<li><a href="{{ route('help.article', ['troubleshooting', 'no-visits']) }}">Kommer det ingen besøk?</a></li>@endunless
            <li><a href="{{ route('help.article', ['troubleshooting', 'logins-and-apps']) }}">Tell bare noen av sidene</a></li>
            <li><a href="{{ route('help.article', ['privacy', 'privacy-policy']) }}">Nevn statistikken i personvernerklæringen</a></li>
        </ul>
    </section>
</x-site-settings>
