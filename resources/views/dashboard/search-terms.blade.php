<x-app title="Søkeord på Google" :site="$site" :shared="$shared">
    <div class="head"><div><p style="margin: 0 0 6px"><a href="{{ $backUrl }}">Tilbake til dashbordet</a></p><h1>Søkeord på Google</h1></div>
        <div class="controls">@include('partials.period')</div></div>
    <section class="card">
        {{-- app.js puts this in the dialog on the dashboard. --}}
        <div class="full-list" data-list data-title="Søkeord på Google">
            <p class="small muted">{{ $period->label() }}.@if ($search['more']) Viser de {{ $search['rows']->count() }} med flest klikk.@endif</p>
            @if ($search['rows']->count() > 10)
                <div class="field" data-find hidden><label for="finn">Søk i listen</label><input id="finn" type="search" autocomplete="off" spellcheck="false"></div>
            @endif
            @include('partials.search-terms', ['rowUrl' => fn (string $term) => request()->fullUrlWithQuery(['rad' => $term])])
            <p class="empty" role="status" data-none hidden>Ingen treff på søket.</p>
        </div>
    </section>
</x-app>
