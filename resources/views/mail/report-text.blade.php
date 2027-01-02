@php($totals = $report->totals)
@if ($note = $report->previewNote())
{!! $note !!}

@endif
{!! $totals->visits === 0 ? 'Vi har ikke registrert besøk på nettsiden '.$report->lastPeriod().'.' : ($report->unfinished ? num($totals->visitors).' besøkende har vært innom nettsiden '.$report->lastPeriod().'.' : 'God mandag! '.num($totals->visitors).' besøkende var innom nettsiden '.$report->lastPeriod().'.') !!}

@if (! $totals->visits)
{!! $report->noVisits() !!}

@else
{!! $report->summary() !!}

Besøkende: {!! num($totals->visitors) !!}
Sidevisninger: {!! num($totals->pageviews) !!}
Kundevink: {!! num($totals->leads) !!}
Tid per besøk: {!! App\Support\Format::duration($totals->averageSeconds()) !!}

@if ($report->kinds)
Kundevink: {!! App\Support\Format::actions($report->kinds) !!}

@endif
@if ($report->sources)
Hvor kom de fra?
@foreach ($report->sources as $source)
- {!! $source['name'] !!}: {!! num($source['visitors']) !!} besøkende, {!! num($source['leads']) !!} kundevink
@endforeach

@endif
@if ($report->pages)
Mest leste sider
@foreach ($report->pages as $page)
- {!! $page['name'] !!}: {!! num($page['visitors']) !!} besøkende, {!! num($page['leads']) !!} kundevink
@endforeach

@endif
@if ($report->searchTerms)
Dette søkte de på i Google
@foreach ($report->searchTerms as $term)
- {!! $term['term'] !!}: {!! num($term['clicks']) !!} klikk
@endforeach

@endif
@endif
@if ($report->tip)
{{ $report->monthly ? 'Månedens' : 'Ukas' }} vink: {!! $report->tip !!}

@endif
Åpne dashbordet: {!! $link !!}

Hilsen {!! $account->senderName() !!}

Vi tar vare på dem som besøker deg. Tallene er laget med GDPR og privatliv i tankene: ingen informasjonskapsler, ingen lagrede IP-adresser, og alt ligger i Norge.

@if ($unsubscribe)
Meld deg av: {!! $unsubscribe !!}
@endif
