{{-- Period and comparison. Expects $period. The keys work anywhere on the page, see app.js. --}}
@php
    $shared ??= false;
    $earlier = $period->step(-1);
    $later = $period->step(1);
    $clear = ['periode' => null, 'fra' => null, 'til' => null, 'steg' => null];
    $buckets = ['day' => 'dag', 'week' => 'uke', 'month' => 'maned', 'year' => 'ar'];
    $compared = $period->previous();
@endphp
<a class="btn plain" @if ($earlier) href="{{ view_url($earlier + $clear) }}" @else aria-disabled="true" @endif aria-label="Forrige periode"><x-icon name="left" /></a>
<a class="btn plain" @if ($later) href="{{ view_url($later + $clear) }}" @else aria-disabled="true" @endif aria-label="Neste periode"><x-icon name="right" /></a>
<details class="menu">
    <summary class="btn outline"><x-icon name="calendar" />{{ $period->label() }}</summary>
    <div class="drop period">
        @if ($compare ?? false)
            <div class="segments" role="group" aria-label="Steg i grafen">
                @foreach (App\Support\Period::STEPS as $step => $label)
                    @if ($period->allows($step))
                        <a href="{{ view_url(['steg' => $step]) }}" @if (($buckets[$period->bucket()] ?? '') === $step) aria-current="true" @endif>{{ $label }}</a>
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
                <a href="{{ view_url(['periode' => $preset] + $clear) }}" data-key="{{ $key }}" aria-keyshortcuts="{{ $key }}" @if ($period->preset === $preset) aria-current="true" @endif>{{ App\Support\Period::PRESETS[$preset] }} <kbd aria-hidden="true">{{ $key }}</kbd></a>
            @endforeach
            <hr>
        @endforeach
        <form class="stack" method="get">
            @include('partials.keep-query', ['except' => ['periode', 'fra', 'til', 'steg', 'page']])
            <div class="dates">
                <div class="field"><label for="fra">Fra</label><input type="date" id="fra" name="fra" value="{{ $period->from->toDateString() }}" max="{{ $period->today()->toDateString() }}" required></div>
                <div class="field"><label for="til">Til</label><input type="date" id="til" name="til" value="{{ $period->to->toDateString() }}" max="{{ $period->today()->toDateString() }}" required></div>
            </div>
            <button class="btn">Vis datoene</button>
        </form>
    </div>
</details>
@if (($compare ?? false) && $period->canCompare())
    <details class="menu">
        <summary class="btn outline">{{ $period->comparison === 'ingen' ? 'Ingen sammenligning' : 'Sammenlign: '.mb_strtolower(App\Support\Period::COMPARISONS[$period->comparison]) }}</summary>
        <div class="drop">
            @foreach (App\Support\Period::COMPARISONS as $key => $label)
                <a href="{{ view_url(['mot' => $key]) }}" @if ($period->comparison === $key) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
            @if ($compared)
                <hr>
                @if ($period->alwaysMatchesWeekdays())
                    <span class="item" role="switch" aria-checked="true" aria-disabled="true"><i class="switch"></i>Samme ukedager</span>
                    <p class="small muted note">Perioden er hele uker, så ukedagene passer alltid.</p>
                @elseif ($shared)
                    <a href="{{ view_url(['ukedager' => $period->matchWeekdays ? '0' : '1']) }}" role="switch" aria-checked="{{ $period->matchWeekdays ? 'true' : 'false' }}"><i class="switch"></i>Samme ukedager</a>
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
