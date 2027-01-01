{{-- How many of one kind of kundevink came from each part of the page. Forms also show how many used each button. Expects $places, $buttons, $name and $period. --}}
@php($sum = $places->sum('actions'))
@if ($sum === 0)
    <h2>Hvor på siden</h2>
    <p class="muted">Ingen slike kundevink i perioden.</p>
@else
    <p>{{ App\Support\Format::action($name) }}, {{ mb_strtolower($period->label()) }}: {{ tall($sum) }} i alt.</p>
    <div class="tables">
        <div>
            <h2>Hvor på siden</h2>
            <table class="bars warm">
                <thead><tr><th scope="col">Del av siden</th><th scope="col" class="num">Antall</th><th scope="col" class="num">Andel</th></tr></thead>
                <tbody>
                    @foreach ($places as $part)
                        <tr style="--w: {{ round($part->actions / $places->max('actions') * 100, 1) }}%">
                            <th scope="row">{{ $part->place === null ? 'Ikke registrert' : App\Tracking\Place::label($part->place) }}@if ($part->place) <code class="small muted">{{ App\Tracking\Place::tags($part->place) }}</code>@endif</th>
                            <td class="num">{{ tall($part->actions) }}</td>
                            <td class="num"><strong>{{ App\Support\Format::percent($part->actions / $sum) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($buttons->whereNotNull('button')->isNotEmpty())
            <div>
                <h2>Tekst på knappen</h2>
                <table class="bars warm">
                    <thead><tr><th scope="col">Tekst</th><th scope="col" class="num">Antall</th><th scope="col" class="num">Andel</th></tr></thead>
                    <tbody>
                        @foreach ($buttons as $button)
                            <tr style="--w: {{ round($button->actions / $buttons->max('actions') * 100, 1) }}%">
                                <th scope="row">{{ $button->button === null ? 'Ikke registrert' : "«{$button->button}»" }}</th>
                                <td class="num">{{ tall($button->actions) }}</td>
                                <td class="num"><strong>{{ App\Support\Format::percent($button->actions / $sum) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <p class="small muted">{{ $name === 'skjema'
        ? 'Teller det første skjemaet i hvert besøk. Sender noen to skjemaer, er bare det første med.'
        : 'Teller det første trykket i hvert besøk. Trykker noen både øverst og nederst, er bare det første med.' }}
        @if ($places->contains('place', null) || ($buttons->contains('button', null) && $buttons->count() > 1)) «Ikke registrert» er kundevink der koden ikke sendte dette.@endif
        @if ($period->from->lt(App\Stats\SiteStats::rawSince()))Dette finnes bare for de siste {{ config('kundevink.retention_days') }} dagene.@endif</p>
@endif
