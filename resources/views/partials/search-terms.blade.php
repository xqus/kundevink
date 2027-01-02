{{-- Search terms from Google, on the dashboard and in the whole list. --}}
@php
    $total = $search['total'];
    $rowUrl ??= null;
    $max = max(1, $search['rows']->max('clicks') ?? 1);
    $hidden = max(0, $total->clicks - $search['named']);
@endphp
@if ($search['rows']->isEmpty() && ! $total->impressions)
    <p class="empty">{{ match (true) {
        ! $search['newest'] => 'Google har ikke gitt oss noen tall ennå.',
        $search['newest']->toDateString() < $period->from->toDateString() => 'Google er ikke klar med tallene for denne perioden ennå. Velg en lengre periode, så dukker de opp.',
        default => 'Nettsiden dukket ikke opp på Google i denne perioden.',
    } }}</p>
@else
    <div class="search-summary">
        <p class="lead">Google viste nettsiden
            @if ($total->clicks)
                {{ num($total->impressions) }} {{ (int) $total->impressions === 1 ? 'gang' : 'ganger' }}, og det ga <span class="marker">{{ num($total->clicks) }} klikk</span>.
            @else
                <span class="marker">{{ num($total->impressions) }} {{ (int) $total->impressions === 1 ? 'gang' : 'ganger' }}</span>, men ingen trykket seg inn.
            @endif
        </p>
        <p>{{ App\Search\Summary::details($total) }}</p>
    </div>
    @if ($search['rows']->isEmpty())
        <p class="empty">Google har ikke navngitt noen av søkene i perioden.</p>
    @else
        <div class="scroll">
            <table class="bars terms">
                <thead><tr>
                    <th scope="col">Søkeord</th>
                    <th scope="col" class="num">Klikk</th>
                    <th scope="col" class="num shown">Visninger</th>
                    <th scope="col" class="num rate">Klikkrate</th>
                    <th scope="col" class="num" data-low-first>Plassering</th>
                </tr></thead>
                <tbody>
                    @foreach ($search['rows'] as $row)
                        <tr style="--w: {{ round($row->clicks / $max * 100, 1) }}%" data-name="{{ $row->term }}" @if ($rowUrl) data-meta="{{ $rowUrl($row->term) }}" @endif>
                            <th scope="row" title="{{ $row->term }}">{{ $row->term }}</th>
                            <td class="num" data-n="{{ $row->clicks }}"><strong>{{ num($row->clicks) }}</strong></td>
                            <td class="num shown" data-n="{{ $row->impressions }}">{{ num($row->impressions) }}</td>
                            <td class="num rate" data-n="{{ $row->rate ?? 0 }}">{{ App\Support\Format::percent($row->rate ?? 0, 1) }}</td>
                            <td class="num" data-n="{{ $row->position ?? 0 }}">{{ num($row->position ?? 0, 1) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endif
<p class="small muted">Tall fra Google Search Console{{ $search['newest'] ? ' til og med '.$search['newest']->isoFormat('D. MMMM') : '' }}. Google er vanligvis et par dager på etterskudd.
    @if ($hidden > 0) {{ num($hidden) }} av klikkene kom fra søk som ikke er med i listen, mest fordi Google skjuler sjeldne søk.@endif
    Tallene kan ikke knyttes til enkeltbesøk eller kundevink{{ ($filters ?? []) ? ', og følger ikke filtrene du har valgt' : '' }}.</p>
