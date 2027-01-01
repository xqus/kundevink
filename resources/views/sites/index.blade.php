@php($agency = $account?->isAgency())
<x-app :title="$agency ? 'Kontrollpanel' : 'Nettsteder'">
    <div class="head">
        <div>
            <h1>{{ $agency ? $account->name : 'Nettstedene dine' }}</h1>
            @if ($rows->isNotEmpty())
                @php($total = $rows->sum(fn ($row) => $row->now->kundevink))
                <p>Siste 7 dager: <strong>{{ tall($total) }} kundevink</strong> og {{ tall($rows->sum(fn ($row) => $row->now->visitors)) }} besøkende på {{ $rows->count() === 1 ? 'ett nettsted' : tall($rows->count()).' nettsteder' }}.</p>
            @endif
        </div>
        @if ($account)
            <div class="controls">
                @if ($agency)<a class="btn plain" href="{{ route('help.section', 'byra') }}">Hjelp for webbyråer</a><a class="btn outline" href="{{ route('account') }}">Navn og logo</a>@endif
                <a class="btn" href="{{ route('sites.create') }}">Legg til nettsted</a>
            </div>
        @endif
    </div>

    @if ($agency && $rows->isNotEmpty() && (! $account->logo_path || ! $account->reply_to))
        <p class="notice">Mandagsmailen går ut i navnet {{ $account->name }}. <a href="{{ route('account') }}">Legg til {{ ! $account->logo_path && ! $account->reply_to ? 'logo og svaradresse' : ($account->logo_path ? 'svaradresse' : 'logo') }}</a>, så kundene kjenner dere igjen.</p>
    @endif

    <section class="card">
        @if ($rows->isEmpty())
            <h2>{{ $account ? 'Legg til det første nettstedet' : 'Du har ikke tilgang til noen nettsteder' }}</h2>
            <p class="muted">{{ $account ? 'Du får en kodelinje som limes inn på nettsiden. Etterpå ser du tallene her.' : 'Be byrået ditt om å gi deg tilgang.' }}</p>
        @else
            @if ($rows->count() > 5)
                <form class="row" method="get">
                    <div class="field"><label for="sok">Finn nettsted</label><input type="search" id="sok" data-search="#nettsteder tbody tr" data-none="ingen-treff" autocomplete="off"></div>
                    <div class="field" style="flex: 0 1 240px"><label for="sorter">Sorter etter</label>
                        <select id="sorter" name="sorter" data-submit-on-change>@foreach ($sorts as $key => $label)<option value="{{ $key }}" @selected($key === $sort)>{{ $label }}</option>@endforeach</select></div>
                </form>
            @endif
            <table class="list cards-on-phone" id="nettsteder">
                <thead><tr>
                    <th scope="col">Nettsted</th><th scope="col" class="num">Kundevink, 7 dager</th><th scope="col" class="num">Besøkende, 7 dager</th>
                    <th scope="col">Sporing</th>@if ($agency)<th scope="col">Mandagsmail</th><th scope="col">Tilgang</th>@endif
                </tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php($site = $row->site)
                        <tr data-words="{{ mb_strtolower($site->name.' '.$site->host) }}">
                            <th scope="row"><a href="{{ route('dashboard', $site) }}">{{ $site->name }}</a><br><span class="muted small">{{ $site->host }}</span></th>
                            @foreach (['kundevink' => 'Kundevink', 'visitors' => 'Besøkende'] as $key => $label)
                                @php($change = $row->now->$key - $row->before->$key)
                                <td class="num" data-label="{{ $label }}"><span><strong>{{ tall($row->now->$key) }}</strong>
                                    @if ($row->before->visits)<span class="small {{ $change > 0 ? 'up' : ($change < 0 ? 'down' : 'muted') }}">{{ $change === 0 ? 'uendret' : ($change > 0 ? '↑ ' : '↓ ').tall(abs($change)) }}</span>@endif</span></td>
                            @endforeach
                            <td data-label="Sporing">
                                @if ($row->status === 'ok')<span class="status">Virker</span>
                                @elseif ($account)<a class="status {{ $row->status }}" href="{{ route('settings', $site) }}">{{ $row->status === 'waiting' ? 'Hent sporingskode' : 'Ingen besøk på 3 dager' }}</a>
                                @else<span class="status {{ $row->status }}">{{ $row->status === 'waiting' ? 'Ikke koblet til' : 'Ingen besøk på 3 dager' }}</span>@endif
                            </td>
                            @if ($agency)
                                <td data-label="Mandagsmail"><a href="{{ route('reports', $site) }}" style="font-weight: 500">{{ $site->report_frequency === 'off' ? 'Av' : ($site->recipients_count === 0 ? 'Legg til mottaker' : ($site->recipients_count === 1 ? '1 mottaker' : $site->recipients_count.' mottakere')) }}</a></td>
                                <td data-label="Tilgang"><a href="{{ route('settings', $site) }}#kunder" style="font-weight: 500">{{ $site->clients_count === 0 ? 'Inviter kunde' : ($site->clients_count === 1 ? '1 kunde' : $site->clients_count.' kunder') }}</a></td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="empty" id="ingen-treff" hidden>Ingen nettsteder passer til søket.</p>
        @endif
    </section>
</x-app>
