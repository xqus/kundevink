{{-- One row in a list, opened: a small chart over time, and what was sent along with it. --}}
@php
    $unit = $actions ? 'Antall' : 'Besøkende';
    $step = ['hour' => 'time', 'day' => 'dag', 'week' => 'uke'][$bucket];
    $top = collect($points)->sortByDesc('value')->first();
@endphp
<div @class(['row-more', 'warm' => $actions])>
    @if (count($points) > 1 && $top['value'] > 0)
        <figure class="mini">
            <figcaption><span>{{ $unit }} per {{ $step }}</span> <output data-tip-text>Mest: {{ tall($top['value']) }} {{ $top['label'] }}</output></figcaption>
            <div class="mini-bars" role="img" aria-label="{{ $unit }} per {{ $step }}. Mest: {{ tall($top['value']) }} {{ $top['label'] }}.">
                @foreach ($points as $point)
                    <span data-tip="{{ $point['value'] === null ? '' : ucfirst($point['label']).': '.tall($point['value']) }}"><i style="height: {{ round($point['value'] / $top['value'] * 100, 1) }}%"></i></span>
                @endforeach
            </div>
            <div class="mini-axis" aria-hidden="true"><span>{{ $points[0]['short'] }}</span><span>{{ end($points)['short'] }}</span></div>
        </figure>
    @endif
    @if ($meta->isEmpty())
        <p class="muted">Ingen meta er sendt med denne i perioden.</p>
    @else
        <div class="row-meta">
            @foreach ($meta as $key => $values)
                @php
                    $column = $actions ? 'actions' : 'visitors';
                    $missing = $actions ? $total - $values->sum('actions') : 0;
                    $whole = max(1, $total, $actions ? $values->sum('actions') : $values->max('visitors'));
                @endphp
                <table>
                    <thead><tr><th scope="col">{{ App\Tracking\Meta::label($key) }}</th><th scope="col" class="num">{{ $unit }}</th>@unless ($actions)<th scope="col" class="num">Kundevink</th>@endunless</tr></thead>
                    <tbody>
                        @foreach ($values as $row)
                            <tr style="--w: {{ round($row->$column / $whole * 100, 1) }}%"><th scope="row">@include('partials.meta-value', ['key' => $key, 'text' => $row->text])</th><td class="num">{{ tall($row->$column) }} <span class="share">{{ App\Support\Format::percent($row->$column / $whole) }}</span></td>@unless ($actions)<td class="num">{{ tall($row->kundevink) }}</td>@endunless</tr>
                        @endforeach
                        @if ($missing > 0)
                            <tr class="muted" style="--w: {{ round($missing / $whole * 100, 1) }}%"><th scope="row">Ikke registrert</th><td class="num">{{ tall($missing) }} <span class="share">{{ App\Support\Format::percent($missing / $whole) }}</span></td></tr>
                        @endif
                    </tbody>
                </table>
            @endforeach
        </div>
    @endif
</div>
