<x-app :title="'Statistikk for '.$site->host" :site="$site" :shared="true">
    <div class="head">
        <div><h1>Statistikk</h1><p>{{ $site->host }} har valgt å vise disse tallene til alle.</p></div>
        <details class="menu">
            <summary class="btn outline"><x-icon name="calendar" />{{ $period->label() }}</summary>
            <div class="drop">
                @foreach ($periods as $key => $label)
                    <a href="{{ route('public', ['publicId' => $site->public_id, 'period' => $key, 'metric' => $metric]) }}" @if ($period->preset === $key) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </div>
        </details>
    </div>

    @include('partials.chart')

    <div class="grid panels">
        @foreach ($panels as $panel)
            <section class="card" style="gap: 10px">
                <div class="tabs" role="tablist" data-panes aria-label="{{ App\Stats\Dimension::LABELS[array_key_first($panel)][1] }}">
                    @foreach ($panel as $dimension => $rows)
                        <button role="tab" id="fane-{{ $dimension }}" aria-controls="rute-{{ $dimension }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? 0 : -1 }}">{{ App\Stats\Dimension::LABELS[$dimension][1] }}</button>
                    @endforeach
                </div>
                @foreach ($panel as $dimension => $rows)
                    <div role="tabpanel" id="rute-{{ $dimension }}" aria-labelledby="fane-{{ $dimension }}" @if (! $loop->first) hidden @endif>
                        @include('partials.bars', ['public' => true])
                    </div>
                @endforeach
            </section>
        @endforeach
    </div>
    @if ($panels)<p class="small muted">Rader med færre enn {{ App\Stats\PublicParts::MIN_VISITORS }} besøkende vises ikke.</p>@endif
</x-app>
