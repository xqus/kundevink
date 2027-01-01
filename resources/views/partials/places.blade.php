{{-- How many of one kind of kundevink came from each part of the page. Expects $places, $name and $period. --}}
@php($sum = $places->sum('actions'))
<h2>Hvor på siden</h2>
@if ($sum === 0)
    <p class="muted">Ingen slike kundevink i perioden.</p>
@else
    <p>{{ App\Support\Format::action($name) }}, {{ mb_strtolower($period->label()) }}: {{ tall($sum) }} i alt.</p>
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
    <p class="small muted">Teller det første trykket i hvert besøk. Trykker noen både øverst og nederst, er bare det første med.@if ($places->contains('place', null)) «Ikke registrert» er kundevink der koden ikke sendte plasseringen.@endif @if ($period->from->lt(App\Stats\SiteStats::rawSince()))Plasseringen finnes bare for de siste {{ config('kundevink.retention_days') }} dagene.@endif</p>
@endif
