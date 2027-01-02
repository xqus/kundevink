{{-- One dimension as a table with a thin bar per row. On a public page, rows are not links and lead can be left out. --}}
@php
    $public ??= false;
    $showLeads ??= true;
    $metaKey ??= null;
    $rowUrl ??= fn (string $value) => view_url(['filter' => [$dimension => $value] + $filters]);
    $metaUrl ??= null;
    $opened ??= null;
    // A country opens with its cities. Other rows filter the dashboard.
    $opens = $dimension === 'country' && ! $public;
    $pictures = App\Support\Symbol::has($dimension);
    $actions = App\Stats\Dimension::countsActions($dimension);
    $column = $actions ? 'actions' : 'visitors';
    $max = max(1, $rows->max($column) ?? 1);
    $sum = max(1, $sum ?? $rows->sum($column));
@endphp
@if ($rows->isEmpty())
    <p class="empty">{{ $dimension === 'event' ? 'Ingen andre hendelser i perioden.' : ($dimension === 'lead' ? 'Ingen kundevink i perioden.' : 'Ingen besøk i perioden.') }}</p>
@else
    <div class="scroll">
        <table @class(['bars', 'warm' => $actions])>
            <thead><tr>
                <th scope="col">{{ $metaKey === null ? App\Stats\Dimension::LABELS[$dimension][0] : 'Verdi' }}</th>
                <th scope="col" class="num">{{ $actions ? 'Antall' : 'Besøkende' }}</th>
                @if ($actions || $showLeads)<th scope="col" class="num">{{ $actions ? 'Andel' : 'Kundevink' }}</th>@endif
            </tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    @php($label = $metaKey === null ? App\Support\Format::value($dimension, $row->value) : App\Tracking\Meta::text($metaKey, $row->text))
                    <tr style="--w: {{ round($row->$column / $max * 100, 1) }}%" data-name="{{ $label }}" @if ($metaUrl) data-meta="{{ $metaUrl($row->value) }}" @endif @if ($opened === $row->value) data-open @endif>
                        <th scope="row" @if ($public) title="{{ $label }}" @endif>@if ($pictures)<x-symbol :dimension="$dimension === 'city' ? 'country' : $dimension" :value="$dimension === 'city' ? $row->country : $row->value" /> @endif @if ($public){{ $label }}@else<a href="{{ $rowUrl($row->value) }}" @if ($opens) {{ $metaUrl ? 'data-open-row' : 'data-full-list' }} data-title="{{ App\Stats\Dimension::LABELS[$dimension][1] }}" title="{{ $row->value === '' ? 'Se mer' : "Se byene i {$label}" }}" @else title="Vis bare {{ $label }}" @endif>@if ($metaKey === null){{ $label }}@else @include('partials.meta-value', ['key' => $metaKey, 'text' => $row->text])@endif</a>@endif</th>
                        <td class="num" data-n="{{ $row->$column }}">{{ num($row->$column) }}</td>
                        @if ($actions || $showLeads)<td class="num" data-n="{{ $actions ? $row->actions : $row->leads }}"><strong>{{ $actions ? App\Support\Format::percent($row->actions / $sum) : num($row->leads) }}</strong></td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
