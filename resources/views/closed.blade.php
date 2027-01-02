<x-app title="Dashbordet er stengt" :site="$site">
    <div class="head"><h1>Dashbordet er stengt</h1></div>
    <section class="card">
        <p>Tallene for {{ $site->name }} kommer tilbake så snart betalingen er registrert. Ingenting blir borte i mellomtiden.</p>
        <div class="controls"><a class="btn outline" href="{{ route('account') }}#invoice-details">Se fakturaopplysningene</a><a class="btn plain" href="{{ route('settings', $site) }}">Innstillinger for nettstedet</a></div>
    </section>
</x-app>
