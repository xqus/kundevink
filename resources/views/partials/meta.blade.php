{{-- One card for each meta key, with the same columns as the other panels. --}}
<h2 class="section">Meta <span class="small muted">Det som følger med sidevisninger, hendelser og kundevink.@if (! $shared && auth()->user()?->manages($site)) <a href="{{ route('help.article', ['kundevink', 'meta']) }}">Legg til egne</a>@endif</span></h2>
<div class="grid panels fill">
    @foreach ($meta as $key => $values)
        <section class="card" style="gap: 10px">
            <h3>{{ App\Tracking\Meta::label($key) }}</h3>
            @include('partials.expand', ['url' => $detailsUrl('meta', $key), 'title' => App\Tracking\Meta::label($key), 'more' => true])
            @include('partials.bars', ['dimension' => 'meta', 'metaKey' => $key, 'rows' => $values->take(App\Http\Controllers\DashboardController::CARD_ROWS)])
        </section>
    @endforeach
</div>
