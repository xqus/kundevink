<x-app :title="'Statistikk for '.$site->domain" :site="$site" :shared="true">
    <div class="head">
        <div><h1>Statistikk</h1><p>{{ $site->domain }} har valgt å vise disse tallene til alle.</p></div>
        <details class="menu">
            <summary class="btn outline"><x-icon name="calendar" />{{ $period->label() }}</summary>
            <div class="drop">
                @foreach ($periods as $key => $label)
                    <a href="{{ route('public', ['publicId' => $site->public_id, 'periode' => $key, 'tall' => $metric]) }}" @if ($period->preset === $key) aria-current="true" @endif>{{ $label }}</a>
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
                        @if (in_array($dimension, ['by', 'land']) && $rows->contains(fn ($row) => $row->value !== ''))
                            <p class="small muted" style="padding: 8px 8px 0">Omtrentlig sted. Data fra <a href="https://db-ip.com" rel="noopener">DB-IP</a>.</p>
                        @endif
                    </div>
                @endforeach
            </section>
        @endforeach
    </div>
    <p class="small muted">En besøkende telles på nytt hver dag. @if ($panels)Rader med færre enn {{ App\Stats\PublicParts::MIN_VISITORS }} besøkende vises ikke.@endif</p>
</x-app>
