{{-- One row in a list, opened: a small chart over time, and what was sent along with it. --}}
@php
    $unit = $actions ? 'Antall' : 'Besøkende';
@endphp
<div @class(['row-more', 'warm' => $actions])>
    @include('partials.mini-bars')
    @if ($cities->isNotEmpty())
        <div class="cities">
            <table class="bars">
                <thead><tr><th scope="col">By</th><th scope="col" class="num">Besøkende</th><th scope="col" class="num">Kundevink</th></tr></thead>
                <tbody>
                    @foreach ($cities as $city)
                        @php
                            $name = $city->value === '' ? 'Ukjent by' : $city->value;
                        @endphp
                        <tr style="--w: {{ round($city->visitors / $cities->max('visitors') * 100, 1) }}%"><th scope="row"><a href="{{ $cityUrl($city->value) }}" title="Vis bare {{ $name }}">{{ $name }}</a></th><td class="num">{{ num($city->visitors) }}</td><td class="num"><strong>{{ num($city->leads) }}</strong></td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @if ($countryUrl)
        <p class="only"><a href="{{ $countryUrl }}">Vis bare besøk fra {{ $country === '' ? 'ukjent land' : App\Support\Format::country($country) }}</a></p>
    @endif
    @if ($meta->isEmpty() && $cities->isNotEmpty())
        {{-- The cities are enough. --}}
    @elseif ($meta->isEmpty())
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
                            <tr style="--w: {{ round($row->$column / $whole * 100, 1) }}%"><th scope="row">@include('partials.meta-value', ['key' => $key, 'text' => $row->text])</th><td class="num">{{ num($row->$column) }} <span class="share">{{ App\Support\Format::percent($row->$column / $whole) }}</span></td>@unless ($actions)<td class="num">{{ num($row->leads) }}</td>@endunless</tr>
                        @endforeach
                        @if ($missing > 0)
                            <tr class="muted" style="--w: {{ round($missing / $whole * 100, 1) }}%"><th scope="row">Ikke registrert</th><td class="num">{{ num($missing) }} <span class="share">{{ App\Support\Format::percent($missing / $whole) }}</span></td></tr>
                        @endif
                    </tbody>
                </table>
            @endforeach
        </div>
    @endif
</div>
