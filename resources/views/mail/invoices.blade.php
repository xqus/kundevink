@php
    $heading = "font-family:'Bricolage Grotesque',Arial,sans-serif;font-weight:700;letter-spacing:-0.02em;color:#14312A;";
    $label = 'margin:30px 0 10px;font-size:12px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#52635D;';
    $small = 'font-size:14px;line-height:1.5;color:#52635D;';
    $count = count($overview->invoices);
@endphp
<!doctype html>
<html lang="nb">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="color-scheme" content="light"><title>{{ $overview->subject() }}</title></head>
<body style="margin:0;padding:0;background:#F2F5F1;font-family:Inter,Arial,sans-serif;color:#14312A">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F2F5F1"><tr><td align="center" style="padding:28px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px">
<tr><td style="background:#ffffff;border:1px solid #E3E8E4;border-radius:16px;padding:32px 28px">
    <h1 style="{{ $heading }}margin:0;font-size:28px;line-height:1.2">
        @if ($count)
            {{ $count === 1 ? '1 faktura' : $count.' fakturaer' }} å lage i {{ $overview->monthName() }}, <span style="background:#FFE45E;border-radius:6px;padding:0 5px;white-space:nowrap">{{ num($overview->total()) }} kr</span>{{ $count > 1 ? ' til sammen' : '' }}
        @else
            Ingen fakturaer å lage i {{ $overview->monthName() }}
        @endif
    </h1>

    @foreach ($overview->invoices as $invoice)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px"><tr><td style="border:1px solid #E3E8E4;border-radius:12px;padding:18px 20px">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
                <td valign="top" style="{{ $heading }}font-size:20px;line-height:1.3">{{ $invoice['to'] }}</td>
                <td valign="top" align="right" style="{{ $heading }}font-size:20px;line-height:1.3;white-space:nowrap;padding-left:12px">{{ num($invoice['amount']) }} kr</td>
            </tr></table>
            <div style="{{ $small }}margin-top:4px">
                @foreach ($invoice['details'] as $detail)<div>{{ $detail }}</div>@endforeach
                @if ($invoice['missing'])<div style="color:#8F3A1C;font-weight:600">Mangler {{ implode(' og ', $invoice['missing']) }}</div>@endif
            </div>
            <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:14px;font-size:15px;line-height:1.45">
                <tr><th colspan="2" align="left" style="padding:0 0 6px;font-weight:600;border-bottom:1px solid #E3E8E4">For {{ $invoice['period'] }}@if ($invoice['isFirst']) <span style="background:#FFF9DC;border-radius:6px;padding:2px 7px;font-size:13px;font-weight:500">Første faktura</span>@endif</th></tr>
                @foreach ($invoice['lines'] as $line)
                    <tr><td style="padding:7px 12px 0 0">{{ $line['text'] }}</td><td align="right" valign="top" style="padding:7px 0 0;white-space:nowrap">{{ num($line['amount']) }} kr</td></tr>
                @endforeach
            </table>
            @if ($invoice['sites'])<div style="{{ $small }}margin-top:10px;overflow-wrap:anywhere">{{ $invoice['sites'] }}</div>@endif
            @foreach ($invoice['notes'] as $note)
                <div style="margin-top:12px;padding:10px 14px;background:#FFF9DC;border-radius:10px;font-size:14px;line-height:1.5">{{ $note }}</div>
            @endforeach
        </td></tr></table>
    @endforeach

    @if ($overview->starting)
        <h2 style="{{ $label }}">Første faktura neste måned</h2>
        @foreach ($overview->starting as $start)
            <p style="margin:0 0 6px;font-size:15px;line-height:1.5"><b style="font-weight:600">{{ $start['name'] }}:</b> {{ $start['text'] }}</p>
        @endforeach
    @endif

    @foreach (['Ikke betalt' => $overview->unpaid, 'Følg opp' => $overview->followUps] as $title => $items)
        @if ($items)
            <h2 style="{{ $label }}">{{ $title }}</h2>
            @foreach ($items as $item)
                <p style="margin:0 0 12px;font-size:15px;line-height:1.5"><a href="{{ $item['url'] }}" style="font-weight:600;color:#0F6B50">{{ $item['name'] }}</a>: {{ $item['text'] }}</p>
            @endforeach
        @endif
    @endforeach
    <p style="margin:30px 0 0"><a href="{{ route('admin') }}" style="font-size:15px;color:#0F6B50">Se alle kontoene</a></p>
</td></tr></table>
</td></tr></table>
</body></html>
