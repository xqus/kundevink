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
            <div><dt>Hvor på siden</dt><dd>
                @if ($row->place === null)<span class="muted">Ikke registrert</span>
                @else{{ App\Tracking\Place::label($row->place) }} @if ($row->place !== '')<code>{{ App\Tracking\Place::tags($row->place) }}</code>@endif
                @endif
            </dd></div>
            @if ($row->button !== null)<div><dt>Tekst på knappen</dt><dd>«{{ $row->button }}»</dd></div>@endif
            <div><dt>Kom fra</dt><dd>{{ $row->source }} <span class="muted">{{ $row->channel !== $row->source ? $row->channel : '' }}</span></dd></div>
            <div><dt>Enhet</dt><dd>{{ implode(', ', array_filter([$row->device, $row->browser, $row->system])) ?: 'Ukjent' }}</dd></div>
            <div><dt>Omtrentlig sted</dt><dd>{{ $location ?: 'Ukjent' }}</dd></div>
        </dl>
    </section>
    <section class="card" id="plassering">
        @include('partials.places', ['name' => $row->name])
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
