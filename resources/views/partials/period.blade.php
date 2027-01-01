{{-- Period and comparison. Expects $period. --}}
@php($previous = $period->step(-1))
@php($next = $period->step(1))
<a class="btn plain" href="{{ view_url($previous + ['periode' => null]) }}" aria-label="Forrige periode"><x-icon name="left" /></a>
<a class="btn plain" @if ($next) href="{{ view_url($next + ['periode' => null]) }}" @else aria-disabled="true" @endif aria-label="Neste periode"><x-icon name="right" /></a>
<details class="menu">
    <summary class="btn outline"><x-icon name="calendar" />{{ $period->label() }}</summary>
    <div class="drop">
        @foreach (App\Support\Period::PRESETS as $key => $label)
            <a href="{{ view_url(['periode' => $key, 'fra' => null, 'til' => null]) }}" @if ($period->preset === $key) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
        <hr>
        <form class="stack" method="get">
            @include('partials.keep-query', ['except' => ['periode', 'fra', 'til', 'page']])
            <div class="field"><label for="fra">Fra</label><input type="date" id="fra" name="fra" value="{{ $period->from->toDateString() }}" max="{{ $period->today()->toDateString() }}" required></div>
            <div class="field"><label for="til">Til</label><input type="date" id="til" name="til" value="{{ $period->to->toDateString() }}" max="{{ $period->today()->toDateString() }}" required></div>
            <button class="btn">Vis perioden</button>
        </form>
    </div>
</details>
@if ($compare ?? false)
    <details class="menu">
        <summary class="btn outline">{{ $period->comparison === 'ingen' ? 'Ingen sammenligning' : 'Sammenlign: '.mb_strtolower(App\Support\Period::COMPARISONS[$period->comparison]) }}</summary>
        <div class="drop">
            @foreach (App\Support\Period::COMPARISONS as $key => $label)
                <a href="{{ view_url(['mot' => $key]) }}" @if ($period->comparison === $key) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </details>
@endif
