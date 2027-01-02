@php($manages = auth()->user()->manages($site))
<x-app title="Trakter" :site="$site">
    <div class="head">
        <div><h1>Trakter</h1><p>Følg besøkene steg for steg, og se hvor mange som faller fra på veien.</p></div>
        @if ($rows->isNotEmpty())<div class="controls">@include('partials.filter-menu')@include('partials.period', ['compare' => true])</div>@endif
    </div>
    @if ($rows->isEmpty())
        <section class="card narrow">
            <h2>Ingen trakter ennå</h2>
            @if ($manages)
                <p>En trakt er to eller flere steg, for eksempel forsiden, prissiden og et sendt skjema. Du ser tall med en gang, fordi vi bruker besøkene fra de siste {{ config('product.retention_days') }} dagene.</p>
                <div class="controls"><a class="btn" href="{{ route('funnels.create', $site) }}">Lag en trakt</a><a class="btn plain" href="{{ route('help.article', ['events', 'funnels']) }}">Slik virker trakter</a></div>
            @else
                <p class="muted">De som styrer nettstedet, kan lage dem.</p>
            @endif
        </section>
    @else
        @include('partials.filters')
        <section class="card">
            <div class="card-head"><h2>Traktene dine</h2>
                @if ($manages)<a class="btn outline" href="{{ route('funnels.create', $site) }}">Ny trakt</a>@endif</div>
            <table class="list cards-on-phone">
                <thead><tr><th scope="col">Trakt</th><th scope="col">Steg</th><th scope="col" class="num">Startet</th><th scope="col" class="num">Kom gjennom</th><th scope="col" class="num">Andel</th><th scope="col" class="num">Endring</th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="open">
                            <th scope="row"><a href="{{ route('funnels.show', [$site, $row->funnel] + $query) }}">{{ $row->funnel->name }}</a></th>
                            <td data-label="Steg"><span class="route">@foreach ($row->funnel->steps as $step)<span>{{ $step->label() }}</span>@unless ($loop->last)<x-icon name="right" />@endunless @endforeach</span></td>
                            <td data-label="Startet" class="num">{{ num($row->result->started) }}</td>
                            <td data-label="Kom gjennom" class="num"><strong>{{ num($row->result->completed) }}</strong></td>
                            <td data-label="Andel" class="num">{{ App\Support\Format::percent($row->result->rate, 1) }}</td>
                            <td data-label="Endring" class="num">@if ($row->result->change)<span @class(['up' => $row->result->change['up'] === true, 'down' => $row->result->change['up'] === false])>{{ $row->result->change['text'] }}</span>@else<span class="muted">–</span>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
        <p class="small muted"><a href="{{ route('help.article', ['events', 'funnels']) }}">Slik virker trakter</a></p>
    @endif
</x-app>
