@php($location = implode(', ', array_filter([$row->city, $row->country ? App\Support\Format::country($row->country) : ''])))
<x-app :title="App\Support\Format::session($row->id)" :site="$site">
    <div class="head">
        <div>
            <x-back href="{{ route('visits', $site) }}">Alle økter</x-back>
            <h1>{{ App\Support\Format::session($row->id) }}</h1>
        </div>
    </div>
    <div class="columns-2">
        <section class="card">
            <dl class="facts">
                <div><dt>Startet</dt><dd>{{ Carbon\Carbon::parse($row->started_at)->timezone($site->timezone)->locale('nb')->isoFormat('dddd D. MMMM YYYY [kl.] HH.mm') }}</dd></div>
                <div><dt>Første side</dt><dd>{{ $titles[$row->entry_path] }} @if ($titles[$row->entry_path] !== $row->entry_path)<span class="muted">{{ $row->entry_path }}</span>@endif<x-open-page :site="$site" :path="$row->entry_path" /></dd></div>
                <div><dt>Sidevisninger</dt><dd>{{ num($row->pageviews) }}</dd></div>
                <div><dt>Kundevink</dt><dd>{{ num($row->leads) }}</dd></div>
                <div><dt>Tid på siden</dt><dd>{{ App\Support\Format::duration($row->seconds) }}</dd></div>
                <div><dt>Kom fra</dt><dd>{{ App\Support\Format::value('referrer', $row->source) }} <span class="muted">{{ $row->channel === $row->source ? '' : App\Support\Format::value('channel', $row->channel) }}</span></dd></div>
                <div><dt>Enhet</dt><dd><span class="device">{{ App\Support\Format::value('device', $row->device) }} <x-symbol dimension="browser" :value="$row->browser" />{{ $row->browser === '' ? 'Ukjent nettleser' : App\Support\Format::value('browser', $row->browser) }} <x-symbol dimension="system" :value="$row->system" />{{ $row->system ?: 'Ukjent system' }}</span></dd></div>
                <div><dt>Omtrentlig sted</dt><dd><span class="device"><x-symbol dimension="country" :value="$row->country" />{{ $location ?: 'Ukjent' }}</span></dd></div>
            </dl>
        </section>
        <section class="card">
            <h2>Hva skjedde</h2>
            @include('partials.trail')
        </section>
    </div>
    <p class="small muted">Navnet er tilfeldig og sier ikke hvem som var innom. Neste besøk får et nytt.</p>
</x-app>
