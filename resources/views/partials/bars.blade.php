{{-- One dimension as a table with a thin bar per row. On a public page, rows are not links and kundevink can be left out. --}}
@php
    $public ??= false;
    $showKundevink ??= true;
    $metaKey ??= null;
    $rowUrl ??= fn (string $value) => view_url(['filter' => App\Support\Address::filters([$dimension => $value] + $filters)]);
    $metaUrl ??= null;
    $pictures = App\Support\Symbol::has($dimension);
    $actions = App\Stats\Dimension::countsActions($dimension);
    $column = $actions ? 'actions' : 'visitors';
    $max = max(1, $rows->max($column) ?? 1);
    $sum = max(1, $sum ?? $rows->sum($column));
@endphp
@if ($rows->isEmpty())
    <p class="empty">{{ $dimension === 'hendelse' ? 'Ingen andre hendelser i perioden.' : ($dimension === 'kundevink' ? 'Ingen kundevink i perioden.' : 'Ingen besøk i perioden.') }}</p>
@else
    <div class="scroll">
        <table @class(['bars', 'warm' => $actions])>
            <thead><tr>
                <th scope="col">{{ $metaKey === null ? App\Stats\Dimension::LABELS[$dimension][0] : 'Verdi' }}</th>
                <th scope="col" class="num">{{ $actions ? 'Antall' : 'Besøkende' }}</th>
                @if ($actions || $showKundevink)<th scope="col" class="num">{{ $actions ? 'Andel' : 'Kundevink' }}</th>@endif
            </tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    @php($label = $metaKey === null ? App\Support\Format::value($dimension, $row->value) : App\Tracking\Meta::text($metaKey, $row->text))
                    <tr style="--w: {{ round($row->$column / $max * 100, 1) }}%" data-name="{{ $label }}" @if ($metaUrl) data-meta="{{ $metaUrl($row->value) }}" @endif>
                        <th scope="row" @if ($public) title="{{ $label }}" @endif>@if ($pictures)<x-symbol :dimension="$dimension === 'by' ? 'land' : $dimension" :value="$dimension === 'by' ? $row->country : $row->value" /> @endif @if ($public){{ $label }}@else<a href="{{ $rowUrl($row->value) }}" title="Vis bare {{ $label }}">@if ($metaKey === null){{ $label }}@else @include('partials.meta-value', ['key' => $metaKey, 'text' => $row->text])@endif</a>@endif</th>
                        <td class="num" data-n="{{ $row->$column }}">{{ tall($row->$column) }}</td>
                        @if ($actions || $showKundevink)<td class="num" data-n="{{ $actions ? $row->actions : $row->kundevink }}"><strong>{{ $actions ? App\Support\Format::percent($row->actions / $sum) : tall($row->kundevink) }}</strong></td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
