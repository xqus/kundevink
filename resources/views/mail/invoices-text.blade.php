@forelse ($overview->invoices as $invoice)
{!! $invoice['to'] !!}: {!! num($invoice['amount']) !!} kr
@foreach ($invoice['details'] as $detail)
{!! $detail !!}
@endforeach
@if ($invoice['missing'])
Mangler: {!! implode(' og ', $invoice['missing']) !!}
@endif
For {!! $invoice['period'] !!}{{ $invoice['isFirst'] ? ' (første faktura)' : '' }}:
@foreach ($invoice['lines'] as $line)
- {!! $line['text'] !!}: {!! num($line['amount']) !!} kr
@endforeach
Nettsteder: {!! $invoice['sites'] ?: 'ingen' !!}
@foreach ($invoice['notes'] as $note)
Merk: {!! $note !!}
@endforeach

@empty
Ingen fakturaer å lage i {{ $overview->monthName() }}.

@endforelse
@if (count($overview->invoices) > 1)
Til sammen: {!! num($overview->total()) !!} kr

@endif
@if ($overview->starting)
Første faktura neste måned
@foreach ($overview->starting as $start)
- {!! $start['name'] !!}: {!! $start['text'] !!}
@endforeach

@endif
@if ($overview->unpaid)
Ikke betalt
@foreach ($overview->unpaid as $item)
- {!! $item['name'] !!}: {!! $item['text'] !!}
  {!! $item['url'] !!}
@endforeach

@endif
@if ($overview->followUps)
Følg opp
@foreach ($overview->followUps as $item)
- {!! $item['name'] !!}: {!! $item['text'] !!}
  {!! $item['url'] !!}
@endforeach

@endif
Alle kontoene: {!! route('admin') !!}
