@php($whiteLabel = $account?->hasWhiteLabel())
<x-app title="Nettsteder">
    <div class="head">
        <div>
            <h1>Nettstedene dine</h1>
            @if ($rows->contains(fn ($row) => $row->status !== 'closed'))
                @php($total = $rows->sum(fn ($row) => $row->now->leads))
                <p>Siste 7 dager: <strong>{{ num($total) }} kundevink</strong> og {{ num($rows->sum(fn ($row) => $row->now->visitors)) }} besøkende på {{ $rows->count() === 1 ? 'ett nettsted' : num($rows->count()).' nettsteder' }}.</p>
            @endif
        </div>
        @if ($account)
            <div class="controls">
                @if ($whiteLabel)<a class="btn plain" href="{{ route('help.section', 'agencies') }}">Hjelp for webbyråer</a><a class="btn outline" href="{{ route('account') }}">Navn og logo</a>@endif
                <a class="btn" href="{{ route('sites.create') }}">Legg til nettsted</a>
            </div>
        @endif
    </div>

    @if ($whiteLabel && $rows->isNotEmpty() && (! $account->logo_path || ! $account->reply_to))
        <p class="notice">Mandagsmailen går ut i navnet {{ $account->name }}. <a href="{{ route('account') }}">Legg til {{ ! $account->logo_path && ! $account->reply_to ? 'logo og svaradresse' : ($account->logo_path ? 'svaradresse' : 'logo') }}</a>, så mottakerne kjenner dere igjen.</p>
    @endif

    @if ($rows->isEmpty())
        <section class="card">
            <h2>{{ $account ? 'Legg til det første nettstedet' : 'Du har ikke tilgang til noen nettsteder' }}</h2>
            <p class="muted">{{ $account ? 'Du får en kodelinje som limes inn på nettsiden. Etterpå ser du tallene her.' : 'Be den som har nettstedet, om å gi deg tilgang.' }}</p>
        </section>
    @else
        @if ($rows->count() > 5)
            <form class="row" method="get">
                <div class="field" style="flex: 1 1 260px; max-width: 420px"><label for="site-search">Finn nettsted</label><input type="search" id="site-search" data-search="#sites > li" data-none="no-results" autocomplete="off"></div>
                <div class="field" style="flex: 0 1 240px"><label for="sort">Sorter etter</label>
                    <select id="sort" name="sort" data-submit-on-change>@foreach ($sorts as $key => $label)<option value="{{ $key }}" @selected($key === $sort)>{{ $label }}</option>@endforeach</select></div>
            </form>
        @endif
        <ul class="sites" id="sites">
            @foreach ($rows as $row)
                @php($site = $row->site)
                <li class="card site-card" data-words="{{ mb_strtolower($site->name.' '.$site->host) }}">
                    @if ($row->curve)@include('partials.sparkline', ['values' => $row->curve])@endif
                    <div class="site-card-head">
                        <div><h2><a href="{{ route('dashboard', $site) }}">{{ $site->name }}</a></h2><p class="muted small">{{ $site->host }}</p></div>
                        @if ($row->status === 'closed')<span class="status silent">Ikke tilgjengelig</span>
                        @elseif ($row->status === 'ok')<span class="status">Virker</span>
                        @elseif ($account)<a class="status {{ $row->status }}" href="{{ route('settings.tracking-code', $site) }}">{{ $row->status === 'waiting' ? 'Hent sporingskode' : 'Ingen besøk på 3 dager' }}</a>
                        @else<span class="status {{ $row->status }}">{{ $row->status === 'waiting' ? 'Ikke koblet til' : 'Ingen besøk på 3 dager' }}</span>@endif
                    </div>
                    @if ($row->status === 'closed')
                        <p class="muted site-card-empty">Dashbordet er ikke tilgjengelig akkurat nå.</p>
                    @elseif ($row->status === 'waiting')
                        <p class="muted site-card-empty">Ingen besøk ennå. Tallene kommer når sporingskoden ligger på nettsiden.</p>
                    @else
                        <dl>
                            @foreach (['leads' => 'Kundevink', 'visitors' => 'Besøkende'] as $key => $label)
                                @php($change = $row->now->$key - $row->before->$key)
                                <div><dt>{{ $label }}</dt><dd><strong>@if ($key === 'leads' && $row->now->leads)<span class="marker">{{ num($row->now->leads) }}</span>@else{{ num($row->now->$key) }}@endif</strong>
                                    @if ($row->before->visits) <span class="small {{ $change > 0 ? 'up' : ($change < 0 ? 'down' : 'muted') }}">{{ $change === 0 ? 'uendret' : ($change > 0 ? '↑ ' : '↓ ').num(abs($change)) }}</span>@endif</dd></div>
                            @endforeach
                        </dl>
                    @endif
                    @if ($account?->id === $site->account_id)
                        <p class="site-card-links small">
                            <span>Mandagsmail: <a href="{{ route('reports', $site) }}">{{ $site->report_frequency === 'off' ? 'Av' : ($site->recipients_count === 0 ? 'Legg til mottaker' : ($site->recipients_count === 1 ? '1 mottaker' : $site->recipients_count.' mottakere')) }}</a></span>
                            <span>Tilgang: <a href="{{ route('settings.sharing', $site) }}#clients">{{ $site->clients_count === 0 ? 'Inviter noen' : ($site->clients_count === 1 ? '1 invitert' : $site->clients_count.' inviterte') }}</a></span>
                        </p>
                    @endif
                </li>
            @endforeach
        </ul>
        <p class="empty" id="no-results" role="status" hidden>Ingen nettsteder passer til søket.</p>
    @endif
</x-app>
