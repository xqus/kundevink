<x-app title="Kundevink" :site="$site">
    <div class="head">
        <div><h1>Kundevink</h1><p>Hver gang noen trykker på telefonnummeret eller e-posten, sender et skjema eller gjør noe annet som teller som en henvendelse. Samme handling telles én gang per besøk.</p></div>
        <div class="controls">@include('partials.period')</div>
    </div>
    @include('partials.filters')
    @if ($meta?->isNotEmpty())<section class="card">@include('partials.meta-counts', ['name' => $filters['lead']])</section>@endif
    <section class="card">
        @if ($rows->isEmpty())
            <h2>Ingen kundevink i perioden</h2>
            <p class="muted">Telefonnumre og e-postadresser må være lenker for at trykk skal telles.@if (auth()->user()->manages($site)) Du kan også <a href="{{ route('goals.create', $site) }}">lage et mål</a> for noe annet.@endif</p>
        @else
            @if ($kinds->count() > 1)
                <div class="chips" aria-label="Vis bare én type">
                    @foreach ($kinds as $kind)
                        <a class="chip" href="{{ view_url(['filter' => ['lead' => $kind->value] + $filters]) }}">{{ App\Support\Format::action($kind->value) }} <strong>{{ num($kind->actions) }}</strong></a>
                    @endforeach
                </div>
            @endif
            <table class="list cards-on-phone">
                <thead><tr><th scope="col">Hva</th><th scope="col">Når</th><th scope="col">På siden</th><th scope="col">Kom fra</th><th scope="col">Enhet</th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="open">
                            <th scope="row"><a href="{{ route('leads.show', [$site, $row->day, $row->id] + $periodQuery) }}"><span class="tag">{{ App\Support\Format::action($row->name) }}</span></a>@if ($row->meta !== null) <div class="small muted">{{ App\Tracking\Meta::summary($row->meta) }}</div>@endif</th>
                            <td data-label="Når">{{ Carbon\Carbon::parse($row->occurred_at)->timezone($site->timezone)->locale('nb')->isoFormat('ddd D. MMM [kl.] HH.mm') }}</td>
                            <td data-label="På siden">{{ $titles[$row->path] }}</td>
                            <td data-label="Kom fra">{{ App\Support\Format::value('referrer', $row->source) }}</td>
                            <td data-label="Enhet"><span class="device"><x-visit-symbols :row="$row" />{{ App\Support\Format::value('device', $row->device) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $rows->links() }}
        @endif
    </section>
    <p class="small muted">Vi lagrer ikke hvem som tok kontakt.</p>
</x-app>
