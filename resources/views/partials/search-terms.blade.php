{{-- Search terms from Google, on the dashboard and in the whole list. --}}
@php
    $total = $search['total'];
    $rowUrl ??= null;
    $max = max(1, $search['rows']->max('clicks') ?? 1);
    $hidden = max(0, $total->clicks - $search['named']);
@endphp
@if ($search['rows']->isEmpty() && ! $total->impressions)
    <p class="empty">{{ $search['newest'] ? 'Ingen søk i perioden.' : 'Google har ikke gitt oss noen tall ennå.' }}</p>
@else
    <p>{{ tall($total->clicks) }} klikk fra {{ tall($total->impressions) }} visninger på Google. Klikkraten er {{ App\Support\Format::percent($total->rate ?? 0, 1) }}, og plasseringen {{ tall($total->position ?? 0, 1) }} i snitt.</p>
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
                            <td class="num" data-n="{{ $row->clicks }}"><strong>{{ tall($row->clicks) }}</strong></td>
                            <td class="num shown" data-n="{{ $row->impressions }}">{{ tall($row->impressions) }}</td>
                            <td class="num rate" data-n="{{ $row->rate ?? 0 }}">{{ App\Support\Format::percent($row->rate ?? 0, 1) }}</td>
                            <td class="num" data-n="{{ $row->position ?? 0 }}">{{ tall($row->position ?? 0, 1) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endif
<p class="small muted">Tall fra Google Search Console{{ $search['newest'] ? ' til og med '.$search['newest']->isoFormat('D. MMMM') : '' }}. Google er vanligvis et par dager på etterskudd.
    @if ($hidden > 0) {{ tall($hidden) }} av klikkene kom fra søk som ikke er med i listen, mest fordi Google skjuler sjeldne søk.@endif
    Tallene kan ikke knyttes til enkeltbesøk eller kundevink{{ ($filters ?? []) ? ', og følger ikke filtrene du har valgt' : '' }}.</p>
