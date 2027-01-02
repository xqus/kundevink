@php
    $heading = "font-family:'Bricolage Grotesque',Arial,sans-serif;font-weight:700;letter-spacing:-0.02em;color:#14312A;";
    $label = 'margin:0 0 10px;font-size:12px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#52635D;';
    $text = 'margin:0;font-size:16px;line-height:1.55;color:#14312A;';
    $count = $report->totals->leads;
    // The name follows the config, with the marker on "vink", as in the logo component.
    $wordmark = explode('vink', config('app.name'), 2);
@endphp
<!doctype html>
<html lang="nb">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="color-scheme" content="light"><title>{{ $report->subject() }}</title></head>
<body style="margin:0;padding:0;background:#F2F5F1;font-family:Inter,Arial,sans-serif;color:#14312A">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F2F5F1"><tr><td align="center" style="padding:28px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px">
<tr><td style="background:#ffffff;border:1px solid #E3E8E4;border-radius:16px;padding:32px 28px">

    @if ($note = $report->previewNote())
        <p style="margin:0 0 24px;padding:12px 16px;background:#F2F5F1;border-radius:10px;font-size:14px;line-height:1.5;color:#14312A">{{ $note }}</p>
    @endif
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
        <td style="{{ $heading }}font-size:24px">
            @if ($logo)<img src="{{ $message->embed($logo) }}" alt="{{ $account->name }}" style="display:block;max-height:44px;max-width:200px">
            @elseif ($account->hasWhiteLabel()){{ $account->name }}
            @else{{ $wordmark[0] }}@isset($wordmark[1])<span style="background:#FFE45E;border-radius:4px;padding:0 3px">vink</span>{{ $wordmark[1] }}@endisset @endif
        </td>
        <td align="right" style="font-size:13px;color:#52635D">{{ $report->periodName() }} · {{ $site->name }}</td>
    </tr></table>

    <h1 style="{{ $heading }}margin:28px 0 12px;font-size:30px;line-height:1.15">
        @if ($report->totals->visits === 0)
            Vi har ikke registrert besøk på nettsiden {{ $report->lastPeriod() }}.
        @elseif ($count === 0)
            Nettsiden ga ingen kundevink {{ $report->lastPeriod() }}.
        @else
            God mandag! Nettsiden ga <span style="background:#FFE45E;border-radius:6px;padding:0 5px;white-space:nowrap">{{ num($count) }} kundevink</span> {{ $report->lastPeriod() }}.
        @endif
    </h1>

    @if ($report->totals->visits === 0)
        <p style="{{ $text }}">{{ $report->noVisits() }}</p>
    @elseif ($count === 0)
        <p style="{{ $text }}">{{ num($report->totals->visitors) }} besøkende var innom.@if ($report->recent) De siste fire ukene kom det {{ num($report->recent) }} kundevink.@endif</p>
    @else
        @if ($summary = $report->summary())<p style="{{ $text }}">{{ $summary }}</p>@endif

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:22px">
            @foreach ($report->kinds as $name => $number)
                <tr><td style="padding:11px 16px;background:#F2F5F1;border-bottom:4px solid #ffffff;font-size:16px">{{ App\Support\Format::action($name) }}</td>
                    <td align="right" style="{{ $heading }}padding:11px 16px;background:#F2F5F1;border-bottom:4px solid #ffffff;font-size:22px;width:60px">{{ num($number) }}</td></tr>
            @endforeach
        </table>

        <h2 style="{{ $label }}margin-top:26px">Hvor kom de fra?</h2>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:15px">
            @foreach ($report->sources as $source => $number)
                @php($width = max(3, (int) round($number / $count * 100)))
                <tr><td style="padding:5px 12px 5px 0;width:38%">{{ $report->sourceName($source) }}</td>
                    <td style="padding:5px 0"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F2F5F1;border-radius:6px"><tr><td style="width:{{ $width }}%;height:12px;line-height:12px;font-size:1px;background:#0F6B50;border-radius:6px">&nbsp;</td>@if ($width < 100)<td style="font-size:1px">&nbsp;</td>@endif</tr></table></td>
                    <td align="right" style="padding:5px 0 5px 12px;width:30px;font-weight:600">{{ num($number) }}</td></tr>
            @endforeach
        </table>

        <h2 style="{{ $label }}margin-top:26px">Hvilke sider ga kundevink?</h2>
        <p style="{{ $text }}font-size:15px">@foreach ($report->pages as $page => $number){{ $page }} ({{ num($number) }}){{ $loop->last ? '.' : ', ' }}@endforeach</p>
    @endif

    @if ($report->tip)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:26px"><tr><td style="background:#FFF9DC;border-radius:12px;padding:18px 20px">
            <h2 style="{{ $label }}color:#14312A;margin-bottom:6px">{{ $report->monthly ? 'Månedens vink' : 'Ukas vink' }}</h2><p style="{{ $text }}font-size:15px">{{ $report->tip }}</p></td></tr></table>
    @endif

    @if ($report->totals->visits > 0)
        <h2 style="{{ $label }}margin-top:26px">Resten av tallene</h2>
        <p style="{{ $text }}font-size:15px">{{ $report->traffic() }}</p>
    @endif

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:26px"><tr><td style="background:#0F6B50;border-radius:10px"><a href="{{ $link }}" style="display:inline-block;padding:13px 22px;color:#ffffff;font-weight:600;font-size:15px;text-decoration:none">Se alle tallene</a></td></tr></table>
    @if ($unsubscribe)<p style="margin:10px 0 0;font-size:13px;color:#52635D">Lenken er din egen og virker uten innlogging, så ikke send den videre.</p>@endif
    <p style="{{ $text }}margin-top:26px">Hilsen {{ $account->senderName() }}</p>
</td></tr>
<tr><td style="padding:18px 8px;font-size:12px;line-height:1.6;color:#52635D">
    Et trykk på telefonnummeret betyr ikke alltid at samtalen ble gjennomført. Tallene er lagret i Norge, på servere fra et finsk selskap, og sporingen bruker ikke informasjonskapsler.
    @if ($unsubscribe)<a href="{{ $unsubscribe }}" style="color:#0F6B50">Meld deg av</a>@endif
</td></tr></table>
</td></tr></table>
</body></html>
