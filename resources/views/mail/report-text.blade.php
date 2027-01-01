@php($count = $report->totals->kundevink)
{!! $report->totals->visits === 0 ? 'Vi har ikke registrert besøk på nettsiden '.$report->lastPeriod().'.' : ($count === 0 ? 'Nettsiden ga ingen kundevink '.$report->lastPeriod().'.' : 'God mandag! Nettsiden ga '.tall($count).' kundevink '.$report->lastPeriod().'.') !!}

@if ($count)
{!! $report->summary() !!}

{!! App\Support\Format::actions($report->kinds) !!}

Hvor kom de fra?
@foreach ($report->sources as $source => $number)
- {!! $report->sourceName($source) !!}: {{ $number }}
@endforeach

@endif
@if ($report->tip)
{{ $report->monthly ? 'Månedens' : 'Ukas' }} vink: {!! $report->tip !!}

@endif
@if ($report->totals->visits)
{!! $report->traffic() !!}

@endif
Se alle tallene: {!! $link !!}

Hilsen {!! $account->senderName() !!}

@if ($unsubscribe)
Meld deg av: {!! $unsubscribe !!}
@endif
