@php
    $when = fn (string $time, string $format) => Carbon\Carbon::parse($time)->timezone($site->timezone)->locale('nb')->isoFormat($format);
    $location = implode(', ', array_filter([$row->city, $row->country ? App\Support\Format::country($row->country) : '']));
@endphp
<x-app :title="App\Support\Format::action($row->name)" :site="$site">
    <div class="head">
        <div>
            <x-back href="{{ route('leads', ['site' => $site] + array_filter(request()->only(['period', 'from', 'to']), is_string(...))) }}">Alle kundevink</x-back>
            <h1>{{ App\Support\Format::action($row->name) }}</h1>
        </div>
    </div>
    <div class="detail">
    <section class="card">
        <dl class="facts">
            <div><dt>Når</dt><dd>{{ $when($row->occurred_at, 'dddd D. MMMM YYYY [kl.] HH.mm') }}</dd></div>
            <div><dt>På siden</dt><dd>{{ $titles[$row->path] }} @if ($titles[$row->path] !== $row->path)<span class="muted">{{ $row->path }}</span>@endif<x-open-page :site="$site" :path="$row->path" /></dd></div>
            @foreach (App\Tracking\Meta::read($row->meta) as $key => $value)
                <div><dt>{{ App\Tracking\Meta::label($key) }}</dt><dd>@include('partials.meta-value', ['key' => $key, 'text' => $value])</dd></div>
            @endforeach
            <div><dt>Økt</dt><dd><a href="{{ route('visits.show', [$site, $row->day, $row->visit_id]) }}">{{ App\Support\Format::session($row->visit_id) }}</a></dd></div>
            <div><dt>Kom fra</dt><dd>{{ App\Support\Format::value('referrer', $row->source) }} <span class="muted">{{ $row->channel === $row->source ? '' : App\Support\Format::value('channel', $row->channel) }}</span></dd></div>
            <div><dt>Enhet</dt><dd><span class="device">{{ App\Support\Format::value('device', $row->device) }} <x-symbol dimension="browser" :value="$row->browser" />{{ $row->browser === '' ? 'Ukjent nettleser' : App\Support\Format::value('browser', $row->browser) }} <x-symbol dimension="system" :value="$row->system" />{{ $row->system ?: 'Ukjent system' }}</span></dd></div>
            <div><dt>Omtrentlig sted</dt><dd><span class="device"><x-symbol dimension="country" :value="$row->country" />{{ $location ?: 'Ukjent' }}</span></dd></div>
        </dl>
    </section>
    <section class="card" id="meta">
        @include('partials.meta-counts', ['name' => $row->name])
        <div class="controls">@include('partials.period')</div>
    </section>
    <section class="card">
        <h2>Besøket</h2>
        @include('partials.trail', ['current' => $row->id])
    </section>
    </div>
    <p class="small muted">Vi lagrer ikke hvem som tok kontakt.@if (in_array($row->name, ['phone', 'email'], true)) Vi ser at noen trykket, men ikke om de ringte eller sendte noe.@endif</p>
</x-app>
