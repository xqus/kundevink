{{-- One dimension as a table with a thin bar per row. --}}
@php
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
                <th scope="col" class="num">{{ $actions ? 'Andel' : 'Kundevink' }}</th>
            </tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    @php($label = App\Support\Format::value($dimension, $row->value))
                    <tr style="--w: {{ round($row->$column / $max * 100, 1) }}%">
                        <th scope="row"><a href="{{ view_url(['filter' => [$dimension => $row->value] + $filters]) }}" title="Vis bare {{ $label }}">{{ $label }}</a></th>
                        <td class="num">{{ tall($row->$column) }}</td>
                        <td class="num"><strong>{{ $actions ? App\Support\Format::percent($row->actions / $sum) : tall($row->kundevink) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
