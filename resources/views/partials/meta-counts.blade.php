{{-- How often each meta value came with one kind of kundevink. Expects $meta, $total, $name and $period. --}}
@if ($total === 0)
    <h2>Meta</h2>
    <p class="muted">Ingen slike kundevink i perioden.</p>
@else
    <p>{{ App\Support\Format::action($name) }}, {{ mb_strtolower($period->label()) }}: {{ tall($total) }} i alt.</p>
    @if ($meta->isEmpty())
        <p class="muted">Ingen meta er sendt med disse.</p>
    @endif
    <div class="tables">
        @foreach ($meta as $key => $values)
            @php($missing = $total - $values->sum('kundevink'))
            @php($max = max($missing, $values->max('kundevink')))
            <div>
                <h2>{{ App\Tracking\Meta::label($key) }}</h2>
                <table class="bars warm">
                    <thead><tr><th scope="col">Verdi</th><th scope="col" class="num">Antall</th><th scope="col" class="num">Andel</th></tr></thead>
                    <tbody>
                        @foreach ($values->take(20) as $row)
                            <tr style="--w: {{ round($row->kundevink / $max * 100, 1) }}%">
                                <th scope="row">@include('partials.meta-value', ['key' => $key, 'text' => $row->text])</th>
                                <td class="num">{{ tall($row->kundevink) }}</td>
                                <td class="num"><strong>{{ App\Support\Format::percent($row->kundevink / $total) }}</strong></td>
                            </tr>
                        @endforeach
                        @if ($missing > 0)
                            <tr style="--w: {{ round($missing / $max * 100, 1) }}%">
                                <th scope="row" class="muted">Ikke registrert</th>
                                <td class="num">{{ tall($missing) }}</td>
                                <td class="num"><strong>{{ App\Support\Format::percent($missing / $total) }}</strong></td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>
    <p class="small muted">{{ $name === 'skjema'
        ? 'Teller det første skjemaet i hvert besøk. Sender noen to skjemaer, er bare det første med.'
        : 'Teller det første trykket i hvert besøk. Trykker noen både øverst og nederst, er bare det første med.' }}
        @if ($period->from->lt(App\Stats\SiteStats::rawSince()))Dette finnes bare for de siste {{ config('kundevink.retention_days') }} dagene.@endif</p>
@endif
