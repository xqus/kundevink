@php($manages = auth()->user()->manages($site))
<x-app title="Mål" :site="$site">
    <div class="head">
        <div><h1>Mål</h1><p>Det du vil at de besøkende skal gjøre. Trykk på et mål for å se hvordan de kom dit.</p></div>
        <div class="controls">@include('partials.period')</div>
    </div>
    @include('partials.filters')
    <section class="card" id="goals">
        <div class="card-head"><h2>Målene dine</h2>
            @if ($manages)<a class="btn outline" href="{{ route('goals.create', $site) }}">Nytt mål</a>@endif</div>
        @if ($goals->isEmpty())
            <p class="muted">Trykk på telefonnummer og e-post, og skjemaer som sendes, dukker opp her av seg selv.@if ($manages) Vil du følge noe annet, for eksempel takkesiden etter en bestilling, lager du et nytt mål.@endif</p>
        @else
            <table class="list cards-on-phone">
                <thead><tr><th scope="col">Mål</th><th scope="col">Nådd når</th><th scope="col" class="num">Antall</th><th scope="col" class="num">Endring</th><th scope="col" class="num">Andel av besøkene</th></tr></thead>
                <tbody>
                    @foreach ($goals as $goal)
                        @php($change = $goal->before === null || $period->isOnlyToday() ? null : App\Stats\Chart::change('leads', $goal->count, $goal->before))
                        <tr class="open">
                            <th scope="row"><a href="{{ route('goals', ['site' => $site, 'goal' => $goal->name] + $periodQuery) }}">{{ App\Support\Format::action($goal->name) }}</a>@if ($goal->isLead) <span class="tag small">Kundevink</span>@endif</th>
                            <td data-label="Nådd når" class="muted">{{ App\Stats\GoalStats::condition($goal->name, $goal->goal) }}</td>
                            <td data-label="Antall" class="num"><strong>{{ num($goal->count) }}</strong></td>
                            <td data-label="Endring" class="num">@if ($change)<span @class(['up' => $change['up'] === true, 'down' => $change['up'] === false])>{{ $change['text'] }}</span>@else<span class="muted">–</span>@endif</td>
                            <td data-label="Andel av besøkene" class="num">{{ App\Support\Format::percent($goal->share, 1) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="small muted">Mål med merket <span class="tag">Kundevink</span> er henvendelser, og teller også på dashbordet og i mandagsmailen. <a href="{{ route('help.article', ['events', 'goals']) }}#lead-or-not">Slik avgjøres det</a></p>
        @endif
    </section>
</x-app>
