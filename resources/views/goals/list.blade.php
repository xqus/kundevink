{{-- Every goal with its numbers in the period. Expects $goals, $site, $period and $periodQuery. --}}
<section class="card" id="goals">
    <div class="card-head"><h2>Målene dine</h2>
        @if (auth()->user()->manages($site))<a class="btn outline" href="{{ route('goals.create', $site) }}">Nytt mål</a>@endif</div>
    @if ($goals->isEmpty())
        <p class="muted">Trykk på telefonnummer og e-post, og skjemaer som sendes, dukker opp her av seg selv.@if (auth()->user()->manages($site)) Vil du telle noe annet, for eksempel takkesiden etter en bestilling, lager du et nytt mål.@endif</p>
    @else
        <table class="list cards-on-phone">
            <thead><tr><th scope="col">Mål</th><th scope="col">Telles når</th><th scope="col" class="num">Kundevink</th><th scope="col" class="num">Endring</th><th scope="col" class="num">Andel av besøkene</th></tr></thead>
            <tbody>
                @foreach ($goals as $goal)
                    @php($change = $goal->before === null || $period->isOnlyToday() ? null : App\Stats\Chart::change('leads', $goal->count, $goal->before))
                    <tr class="open">
                        <th scope="row"><a href="{{ route('goals.show', ['site' => $site, 'goal' => App\Support\Address::value('lead', $goal->name)] + $periodQuery) }}">{{ App\Support\Format::action($goal->name) }}</a></th>
                        <td data-label="Telles når" class="muted">{{ App\Stats\GoalStats::condition($goal->name, $goal->goal) }}</td>
                        <td data-label="Kundevink" class="num"><strong>{{ tall($goal->count) }}</strong></td>
                        <td data-label="Endring" class="num">@if ($change)<span @class(['up' => $change['up'] === true, 'down' => $change['up'] === false])>{{ $change['text'] }}</span>@else<span class="muted">–</span>@endif</td>
                        <td data-label="Andel av besøkene" class="num">{{ App\Support\Format::percent($goal->share, 1) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="small muted">Trykk på et mål for å se hvordan de besøkende kom dit.</p>
    @endif
</section>
