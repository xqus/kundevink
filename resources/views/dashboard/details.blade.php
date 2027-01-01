@php($title = $metaKey === null ? App\Stats\Dimension::LABELS[$dimension][1] : App\Tracking\Meta::label($metaKey))
<x-app :title="$title" :site="$site" :shared="$shared">
    <div class="head"><div><p style="margin: 0 0 6px"><a href="{{ $backUrl }}">Tilbake til dashbordet</a></p><h1>{{ $title }}</h1></div>
        <div class="controls">@include('partials.period')</div></div>
    @include('partials.filters')
    <section class="card">
        {{-- app.js puts this in the dialog on the dashboard. --}}
        <div class="full-list" data-list data-title="{{ $title }}">
            <p class="small muted">{{ $period->label() }}{{ $filters ? ', med filtrene du har valgt' : '' }}.@if ($rows->count() >= App\Http\Controllers\DashboardController::LIST_ROWS) Viser de {{ $rows->count() }} største.@endif</p>
            @if ($rows->count() > 10)
                <div class="field" data-find hidden><label for="find">Søk i listen</label><input id="find" type="search" autocomplete="off" spellcheck="false"></div>
            @endif
            @include('partials.bars')
            <p class="empty" role="status" data-none hidden>Ingen treff på søket.</p>
        </div>
    </section>
</x-app>
