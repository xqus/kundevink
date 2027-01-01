<x-app title="Økter" :site="$site">
    <div class="head">
        <div><h1>Økter</h1><p>Ett besøk per rad, med sidene i den rekkefølgen de ble åpnet. Besøkene kan ikke kobles til en person eller følges fra dag til dag.</p></div>
        <div class="controls">@include('partials.period')</div>
    </div>
    @include('partials.filters')
    <section class="card">
        @if ($visits->isEmpty())
            <p class="empty">Ingen besøk i perioden.</p>
        @else
            <table class="list cards-on-phone">
                <thead><tr><th scope="col">Økt</th><th scope="col">Når</th><th scope="col">Hva skjedde</th><th scope="col">Kom fra</th><th scope="col">Enhet</th><th scope="col" class="num">Tid</th></tr></thead>
                <tbody>
                    @foreach ($visits as $visit)
                        <tr>
                            <th scope="row"><a href="{{ route('visits.show', [$site, $visit->day, $visit->id]) }}">{{ App\Support\Format::session($visit->id) }}</a></th>
                            <td data-label="Når" style="white-space: nowrap">{{ Carbon\Carbon::parse($visit->started_at)->timezone($site->timezone)->locale('nb')->isoFormat('ddd D. MMM HH.mm') }}</td>
                            <td><ol class="trail">
                                @foreach (($events[$visit->id] ?? collect())->take(20) as $event)
                                    <li>@if ($event->is_kundevink)<a href="{{ route('kundevink.show', [$site, $event->day, $event->id]) }}"><span class="tag">{{ App\Support\Format::action($event->name) }}</span></a>@else{{ $event->kind === 'pageview' ? $event->path : App\Support\Format::action($event->name) }}@endif</li>
                                @endforeach
                            </ol></td>
                            <td data-label="Kom fra">{{ $visit->source }}</td>
                            <td data-label="Enhet">{{ $visit->device }}</td>
                            <td data-label="Tid" class="num">{{ App\Support\Format::duration($visit->seconds) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $visits->links() }}
        @endif
    </section>
</x-app>
