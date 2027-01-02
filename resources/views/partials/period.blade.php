{{-- Period and comparison. Expects $period. The keys work anywhere on the page, see app.js. --}}
@php
    $shared ??= false;
    $earlier = $period->step(-1);
    $later = $period->step(1);
    $clear = ['period' => null, 'from' => null, 'to' => null, 'step' => null];
    $compared = $period->previous();
    // What the browser asks us to keep for next time, see remember.js.
    $current = $period->preset === 'custom' ? ['from' => $period->from->toDateString(), 'to' => $period->to->toDateString()] : ['period' => $period->preset];
@endphp
<a class="btn plain" @if ($earlier) href="{{ view_url($earlier + $clear) }}" data-remember="{{ json_encode($earlier) }}" @else aria-disabled="true" @endif aria-label="Forrige periode"><x-icon name="left" /></a>
<a class="btn plain" @if ($later) href="{{ view_url($later + $clear) }}" data-remember="{{ json_encode($later) }}" @else aria-disabled="true" @endif aria-label="Neste periode"><x-icon name="right" /></a>
<details class="menu">
    <summary class="btn outline"><x-icon name="calendar" />{{ $period->label() }}</summary>
    <div class="drop period">
        @if ($compare ?? false)
            <div class="segments" role="group" aria-label="Steg i grafen">
                @foreach (App\Support\Period::STEPS as $step => $label)
                    @if ($period->allows($step))
                        <a href="{{ view_url(['step' => $step]) }}" data-remember="{{ json_encode($current + ['step' => $step]) }}" @if ($period->bucket() === $step) aria-current="true" @endif>{{ $label }}</a>
                    @else
                        <span aria-disabled="true" title="Passer ikke til perioden du ser på">{{ $label }}</span>
                    @endif
                @endforeach
            </div>
            <hr>
            @if (isset($live) && ! $shared)
                <button type="button" class="item" data-key="{{ App\Support\Period::LIVE_KEY }}" aria-keyshortcuts="{{ App\Support\Period::LIVE_KEY }}" aria-haspopup="dialog" data-live-shortcut>Akkurat nå <kbd aria-hidden="true">{{ App\Support\Period::LIVE_KEY }}</kbd></button>
            @endif
        @endif
        @foreach (App\Support\Period::GROUPS as $group)
            @foreach ($group as $preset => $key)
                <a href="{{ view_url(['period' => $preset] + $clear) }}" data-remember="{{ json_encode(['period' => $preset]) }}" data-key="{{ $key }}" aria-keyshortcuts="{{ $key }}" @if ($period->preset === $preset) aria-current="true" @endif>{{ App\Support\Period::PRESETS[$preset] }} <kbd aria-hidden="true">{{ $key }}</kbd></a>
            @endforeach
            <hr>
        @endforeach
        <form class="stack" method="get" data-remember-dates>
            @include('partials.keep-query', ['except' => ['period', 'from', 'to', 'step', 'page']])
            <div class="dates">
                <div class="field"><label for="from">Fra</label><input type="date" id="from" name="from" value="{{ $period->from->toDateString() }}" max="{{ $period->today()->toDateString() }}" required></div>
                <div class="field"><label for="to">Til</label><input type="date" id="to" name="to" value="{{ $period->to->toDateString() }}" max="{{ $period->today()->toDateString() }}" required></div>
            </div>
            <button class="btn">Vis datoene</button>
        </form>
    </div>
</details>
@if (($compare ?? false) && $period->canCompare())
    <details class="menu">
        <summary class="btn outline" title="Sammenlign"><x-icon name="compare" />@if ($period->comparison === 'none')Ingen sammenligning @else<span class="sr-only">Sammenlign: </span>{{ App\Support\Period::COMPARISONS[$period->comparison] }}@endif</summary>
        <div class="drop">
            @foreach (App\Support\Period::COMPARISONS as $key => $label)
                <a href="{{ view_url(['compare' => $key]) }}" data-remember="{{ json_encode(['compare' => $key]) }}" @if ($period->comparison === $key) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
            @if ($compared)
                <hr>
                @if ($period->alwaysMatchesWeekdays())
                    <span class="item" role="switch" aria-checked="true" aria-disabled="true"><i class="switch"></i>Samme ukedager</span>
                    <p class="small muted note">Perioden er hele uker, så ukedagene passer alltid.</p>
                @elseif ($shared)
                    <a href="{{ view_url(['weekdays' => $period->matchWeekdays ? '0' : '1']) }}" role="switch" aria-checked="{{ $period->matchWeekdays ? 'true' : 'false' }}"><i class="switch"></i>Samme ukedager</a>
                @else
                    <form method="post" action="{{ route('account.weekdays') }}">
                        @csrf @method('patch')
                        <button class="item" name="match_weekdays" value="{{ $period->matchWeekdays ? 0 : 1 }}" role="switch" aria-checked="{{ $period->matchWeekdays ? 'true' : 'false' }}"><i class="switch"></i>Samme ukedager</button>
                    </form>
                @endif
                <p class="small muted note">Måles mot {{ $compared->range() }}</p>
            @endif
        </div>
    </details>
@endif
