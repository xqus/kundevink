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
            <table class="list cards-on-phone visits">
                <thead><tr><th scope="col">Økt</th><th scope="col">Når</th><th scope="col">Hva skjedde</th><th scope="col">Kom fra</th><th scope="col">Enhet</th><th scope="col" class="num">Tid</th></tr></thead>
                <tbody>
                    @foreach ($visits as $visit)
                        <tr>
                            <th scope="row" class="nowrap"><a href="{{ route('visits.show', [$site, $visit->day, $visit->id]) }}">{{ App\Support\Format::session($visit->id) }}</a></th>
                            <td data-label="Når" class="nowrap">{{ Carbon\Carbon::parse($visit->started_at)->timezone($site->timezone)->locale('nb')->isoFormat('ddd D. MMM HH.mm') }}</td>
                            <td class="summary">@php($happened = App\Support\Trail::summary($events[$visit->id] ?? collect()))<div>
                                <span class="pages" title="{{ $happened['pages'] }}">@foreach ($happened['steps'] as $step)<span class="page-name">{{ $step['path'] }}</span>@if ($step['times'] > 1) × {{ $step['times'] }}@endif @unless ($loop->last) → @endunless @endforeach</span>
                                @foreach ($happened['leads']->take(2) as $event)
                                    <a href="{{ route('leads.show', [$site, $event->day, $event->id]) }}"><span class="tag">{{ App\Support\Format::action($event->name) }}</span></a>
                                @endforeach
                                @if (($more = $happened['leads']->skip(2))->isNotEmpty())
                                    <a href="{{ route('visits.show', [$site, $visit->day, $visit->id]) }}" class="more" title="{{ $names = $more->map(fn ($event) => App\Support\Format::action($event->name))->implode(', ') }}" aria-label="{{ count($more) }} kundevink til: {{ $names }}">+{{ count($more) }}</a>
                                @endif
                            </div></td>
                            <td data-label="Kom fra" class="nowrap">{{ App\Support\Format::value('referrer', $visit->source) }}</td>
                            <td data-label="Enhet" class="nowrap"><span class="device"><x-visit-symbols :row="$visit" />{{ App\Support\Format::value('device', $visit->device) }}</span></td>
                            <td data-label="Tid" class="num nowrap">{{ App\Support\Format::duration($visit->seconds) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $visits->links() }}
        @endif
    </section>
</x-app>
