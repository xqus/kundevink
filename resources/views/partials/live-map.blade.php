{{-- Opens from the number of visitors in the header. Only for people who are signed in and may see single visits. --}}
<dialog class="modal map" id="kart" aria-labelledby="kart-tittel" data-live-map="{{ route('live.map', $site) }}">
    <div class="map-head">
        <h2 id="kart-tittel" data-count tabindex="-1" autofocus>{{ tall($live) }} besøkende akkurat nå</h2>
        <div class="end">
            <button type="button" class="btn plain sound" data-sound aria-pressed="false" aria-label="Lyd" title="Slå på lyden"><x-icon name="muted" /><x-icon name="sound" /></button>
            <form method="dialog"><button class="btn plain" aria-label="Lukk kartet"><x-icon name="close" /></button></form>
        </div>
    </div>
    <div class="map-area" data-area>
        <svg aria-hidden="true" data-land></svg>
        <div data-markers></div>
        <div class="map-views" role="group" aria-label="Utsnitt">
            @foreach (App\Support\TimeZones::mapViews($site->timezone) as $label => $box)
                <button type="button" class="btn outline" data-view="{{ implode(',', $box) }}" aria-pressed="false">{{ $label }}</button>
            @endforeach
        </div>
    </div>
    <div class="map-foot">
        <section>
            <h3><span data-heading>Økter akkurat nå</span> <button type="button" class="link" data-all hidden>Vis alle</button></h3>
            <ul data-sessions></ul>
        </section>
        <section>
            <h3>Dette skjer nå</h3>
            <ul data-log><li class="muted" data-empty>Vi venter på neste treff.</li></ul>
        </section>
    </div>
    @unless (is_file(config('kundevink.geo_database')))
        <p class="notice warn">Stedsdata er ikke lastet ned på serveren ennå, så alle står med ukjent sted. Det hentes av seg selv i løpet av noen minutter.</p>
    @endunless
    <p class="small muted">«Akkurat nå» er de siste fem minuttene. Treff kommer hit etter noen sekunder. Stedet er omtrentlig, og lagres aldri mer nøyaktig enn by. Data fra <a href="https://db-ip.com" rel="noopener">DB-IP</a>.</p>
    <p class="notice warn" data-problem hidden>Får ikke hentet nye tall akkurat nå. Vi prøver igjen.</p>
</dialog>
