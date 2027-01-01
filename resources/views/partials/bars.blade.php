{{-- One dimension as a table with a thin bar per row. On a public page, rows are not links and kundevink can be left out. --}}
@php
    $public ??= false;
    $showKundevink ??= true;
    $pictures = App\Support\Symbol::has($dimension);
    $actions = App\Stats\Dimension::countsActions($dimension);
    $column = $actions ? 'actions' : 'visitors';
    $max = max(1, $rows->max($column) ?? 1);
    $sum = max(1, $rows->sum($column));
@endphp
@if ($rows->isEmpty())
    <p class="empty">{{ $dimension === 'hendelse' ? 'Ingen andre hendelser i perioden.' : ($dimension === 'kundevink' ? 'Ingen kundevink i perioden.' : 'Ingen besøk i perioden.') }}</p>
@else
    <div class="scroll">
        <table @class(['bars', 'warm' => $actions])>
            <thead><tr>
                <th scope="col">{{ App\Stats\Dimension::LABELS[$dimension][0] }}</th>
                <th scope="col" class="num">{{ $actions ? 'Antall' : 'Besøkende' }}</th>
                @if ($actions || $showKundevink)<th scope="col" class="num">{{ $actions ? 'Andel' : 'Kundevink' }}</th>@endif
            </tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    @php($label = App\Support\Format::value($dimension, $row->value))
                    <tr style="--w: {{ round($row->$column / $max * 100, 1) }}%">
                        <th scope="row">@if ($pictures)<x-symbol :dimension="$dimension" :value="$row->value" /> @endif @if ($public){{ $label }}@else<a href="{{ view_url(['filter' => [$dimension => $row->value] + $filters]) }}" title="Vis bare {{ $label }}">{{ $label }}</a>@endif</th>
                        <td class="num">{{ tall($row->$column) }}</td>
                        @if ($actions || $showKundevink)<td class="num"><strong>{{ $actions ? App\Support\Format::percent($row->actions / $sum) : tall($row->kundevink) }}</strong></td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
