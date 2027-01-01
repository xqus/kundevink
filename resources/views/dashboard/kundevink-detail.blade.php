@php
    $when = fn (string $time, string $format) => Carbon\Carbon::parse($time)->timezone(config('kundevink.timezone'))->locale('nb')->isoFormat($format);
    $location = implode(', ', array_filter([$row->city, $row->country ? App\Support\Format::country($row->country) : '']));
@endphp
<x-app :title="App\Support\Format::action($row->name)" :site="$site">
    <div class="head">
        <div>
            <p><a href="{{ route('kundevink', ['site' => $site] + array_filter(request()->only(['periode', 'fra', 'til']), is_string(...))) }}">Alle kundevink</a></p>
            <h1>{{ App\Support\Format::action($row->name) }}</h1>
        </div>
    </div>
    <div class="detail">
    <section class="card">
        <dl class="facts">
            <div><dt>Når</dt><dd>{{ $when($row->occurred_at, 'dddd D. MMMM YYYY [kl.] HH.mm') }}</dd></div>
            <div><dt>På siden</dt><dd>{{ $titles[$row->path] }} @if ($titles[$row->path] !== $row->path)<span class="muted">{{ $row->path }}</span>@endif</dd></div>
            @foreach (App\Tracking\Meta::read($row->meta) as $key => $value)
                <div><dt>{{ App\Tracking\Meta::label($key) }}</dt><dd>@include('partials.meta-value', ['key' => $key, 'text' => $value])</dd></div>
            @endforeach
            <div><dt>Kom fra</dt><dd>{{ $row->source }} <span class="muted">{{ $row->channel !== $row->source ? $row->channel : '' }}</span></dd></div>
            <div><dt>Enhet</dt><dd>{{ implode(', ', array_filter([$row->device, $row->browser, $row->system])) ?: 'Ukjent' }}</dd></div>
            <div><dt>Omtrentlig sted</dt><dd>{{ $location ?: 'Ukjent' }}</dd></div>
        </dl>
    </section>
    <section class="card" id="meta">
        @include('partials.meta-counts', ['name' => $row->name])
        <div class="controls">@include('partials.period')</div>
    </section>
    <section class="card">
        <h2>Besøket</h2>
        <ol class="steps-taken">
            @foreach ($trail as $event)
                <li @if ($event->id === $row->id) aria-current="true" @endif>
                    <span class="muted">{{ $when($event->occurred_at, 'HH.mm') }}</span>
                    <span>@if ($event->kind === 'pageview')Åpnet {{ $titles[$event->path] }}@elseif ($event->is_kundevink)<span class="tag">{{ App\Support\Format::action($event->name) }}</span>@else{{ App\Support\Format::action($event->name) }}@endif</span>
                </li>
            @endforeach
        </ol>
    </section>
    </div>
    <p class="small muted">Vi lagrer ikke hvem som tok kontakt.@if (in_array($row->name, ['telefon', 'epost'], true)) Vi ser at noen trykket, men ikke om de ringte eller sendte noe.@endif @if ($location)Sted fra <a href="https://db-ip.com" rel="noopener">DB-IP</a>.@endif</p>
</x-app>
