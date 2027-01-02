@php
    use App\Support\Format;
    use Illuminate\Support\Str;

    $heading = "font-family:'Bricolage Grotesque',Arial,sans-serif;font-weight:700;letter-spacing:-0.02em;color:#14312A;";
    $label = 'margin:0 0 10px;font-size:12px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#52635D;';
    $text = 'margin:0;font-size:16px;line-height:1.55;color:#14312A;';
    $small = 'margin:10px 0 0;font-size:13px;line-height:1.5;color:#52635D;';
    $column = 'padding:6px 0;font-size:12px;font-weight:500;color:#52635D;border-bottom:1px solid #E3E8E4;';
    $totals = $report->totals;
    $count = $totals->leads;
    $period = $report->monthly ? 'Månedens' : 'Ukas';
    // The name follows the config, with the marker on "vink", as in the logo component.
    $wordmark = explode('vink', config('app.name'), 2);
    $figures = [
        ['Besøkende', num($totals->visitors), 'visitors', '#F2F5F1'],
        ['Sidevisninger', num($totals->pageviews), 'pageviews', '#F2F5F1'],
        ['Kundevink', num($count), 'leads', '#FFF9DC'],
        ['Tid per besøk', preg_replace('/(min|s)\b/u', '<span style="font-size:15px;letter-spacing:0">$1</span>', e(Format::duration($totals->averageSeconds()))), 'seconds', '#F2F5F1'],
    ];
    $busiest = max([1, ...array_map(fn ($day) => (int) $day['visitors'], $report->days)]);
    $most = max([1, ...array_column($report->sources, 'visitors')]);
    $line = fn (bool $last) => $last ? '' : 'border-bottom:1px solid #E3E8E4;';
@endphp
<!doctype html>
<html lang="nb">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="color-scheme" content="light"><title>{{ $report->subject() }}</title>
<style>@media (max-width:480px){.half{display:block!important;width:100%!important;padding:0 0 12px!important}}</style></head>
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

    <h1 style="{{ $heading }}margin:28px 0 12px;font-size:30px;line-height:1.18">
        @if ($totals->visits === 0)
            Vi har ikke registrert besøk på nettsiden {{ $report->lastPeriod() }}.
        @elseif ($report->unfinished)
            <span style="background:#FFE45E;border-radius:6px;padding:0 5px;white-space:nowrap">{{ num($totals->visitors) }} besøkende</span> har vært innom nettsiden {{ $report->lastPeriod() }}.
        @else
            God mandag! <span style="background:#FFE45E;border-radius:6px;padding:0 5px;white-space:nowrap">{{ num($totals->visitors) }} besøkende</span> var innom nettsiden {{ $report->lastPeriod() }}.
        @endif
    </h1>

    @if ($totals->visits === 0)
        <p style="{{ $text }}">{{ $report->noVisits() }}</p>
    @else
        <p style="{{ $text }}">{{ $report->summary() }}</p>

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px">
            @foreach (array_chunk($figures, 2) as $pair)
                <tr>
                    @foreach ($pair as [$name, $number, $figure, $ground])
                        @php($change = $report->change($figure))
                        <td width="50%" valign="top" style="padding:6px {{ $loop->first ? '6px' : '0' }} 6px {{ $loop->first ? '0' : '6px' }}">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td bgcolor="{{ $ground }}" style="background:{{ $ground }};border-radius:12px;padding:14px 16px">
                                <div style="font-size:13px;color:#52635D">{{ $name }}</div>
                                <div style="{{ $heading }}font-size:30px;line-height:1.3">{!! $number !!}</div>
                                <div style="font-size:13px;line-height:1.45;color:#52635D">
                                    @if ($change === null){{ $report->withoutComparison() }}
                                    @elseif ($change['direction'] === 0){{ $change['rest'] }}
                                    @else<b style="font-weight:600;color:{{ $change['direction'] > 0 ? '#0F6B50' : '#8F3A1C' }}">{{ $change['direction'] > 0 ? '▲' : '▼' }} {{ $change['amount'] }}</b> {{ $change['rest'] }}
                                    @endif
                                </div>
                            </td></tr></table>
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </table>

        @if ($report->days)
            <h2 style="{{ $label }}margin-top:26px">Dag for dag</h2>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed">
                <tr>
                    @foreach ($report->days as $day)
                        @php($height = $day['visitors'] === null ? 4 : max(4, (int) round($day['visitors'] / $busiest * 110)))
                        <td valign="bottom" align="center" style="padding:0 4px">
                            <div style="padding-bottom:5px;font-size:13px;font-weight:600;color:{{ $day['visitors'] === null ? '#52635D' : '#14312A' }}">{{ $day['visitors'] === null ? '–' : num($day['visitors']) }}</div>
                            @php($colour = match (true) { $day['visitors'] === null => '#E3E8E4', $day['visitors'] === $busiest => '#0F6B50', default => '#6FB89F' })
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td height="{{ $height }}" bgcolor="{{ $colour }}" style="height:{{ $height }}px;line-height:1px;font-size:1px;background:{{ $colour }};border-radius:6px 6px 2px 2px">&nbsp;</td></tr></table>
                        </td>
                    @endforeach
                </tr>
                <tr>
                    @foreach ($report->days as $day)
                        <td align="center" style="padding:5px 0;font-size:13px;color:#52635D">{{ $day['label'] }}</td>
                    @endforeach
                </tr>
                @if ($count)
                    <tr>
                        @foreach ($report->days as $day)
                            <td align="center" style="height:24px;font-size:13px;font-weight:600;line-height:24px">@if ($day['leads'])<span style="display:inline-block;min-width:12px;padding:0 6px;border-radius:12px;background:#FFE45E">{{ num($day['leads']) }}</span>@else&nbsp;@endif</td>
                        @endforeach
                    </tr>
                @endif
            </table>
            <p style="{{ $small }}">Søylene viser besøkende.@if ($count) Tallet i gult er kundevink den dagen.@endif @if ($report->unfinished) Dagene som ikke har vært, er tomme.@endif</p>
        @endif

        @if ($report->sources)
            <h2 style="{{ $label }}margin:26px 0 4px">Hvor kom de fra?</h2>
            <table width="100%" cellpadding="0" cellspacing="0" style="font-size:15px">
                <tr><th align="left" style="{{ $column }}width:38%">Kilde</th><th style="{{ $column }}width:30%">&nbsp;</th><th align="right" style="{{ $column }}width:19%">Besøkende</th><th align="right" style="{{ $column }}width:13%">Vink</th></tr>
                @foreach ($report->sources as $source)
                    @php($width = max(4, (int) round($source['visitors'] / $most * 100)))
                    <tr><td style="padding:9px 8px 9px 0;{{ $line($loop->last) }}">{{ $source['name'] }}</td>
                        <td style="padding:9px 0;{{ $line($loop->last) }}"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="width:{{ $width }}%;height:12px;line-height:12px;font-size:1px;background:#0F6B50;border-radius:6px">&nbsp;</td>@if ($width < 100)<td style="font-size:1px">&nbsp;</td>@endif</tr></table></td>
                        <td align="right" style="padding:9px 0;font-weight:600;{{ $line($loop->last) }}">{{ num($source['visitors']) }}</td>
                        <td align="right" style="padding:9px 0;{{ $source['leads'] ? '' : 'color:#52635D;' }}{{ $line($loop->last) }}">{{ num($source['leads']) }}</td></tr>
                @endforeach
            </table>
        @endif

        @if ($report->pages)
            <h2 style="{{ $label }}margin:26px 0 4px">Mest leste sider</h2>
            <table width="100%" cellpadding="0" cellspacing="0" style="font-size:15px">
                <tr><th align="left" style="{{ $column }}width:68%">Side</th><th align="right" style="{{ $column }}width:19%">Besøkende</th><th align="right" style="{{ $column }}width:13%">Vink</th></tr>
                @foreach ($report->pages as $page)
                    <tr><td style="padding:9px 8px 9px 0;{{ $line($loop->last) }}">{{ $page['name'] }}</td>
                        <td align="right" style="padding:9px 0;font-weight:600;{{ $line($loop->last) }}">{{ num($page['visitors']) }}</td>
                        <td align="right" style="padding:9px 0;{{ $page['leads'] ? '' : 'color:#52635D;' }}{{ $line($loop->last) }}">{{ num($page['leads']) }}</td></tr>
                @endforeach
            </table>
        @endif

        @if ($report->kinds)
            <h2 style="{{ $label }}margin:26px 0 4px">{{ $period }} {{ $count > 1 ? num($count).' ' : '' }}kundevink</h2>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed">
                @foreach (array_chunk($report->kinds, 3, true) as $row)
                    <tr>
                        @foreach ($row as $name => $number)
                            <td width="33%" valign="top" style="padding:6px {{ $loop->last && count($row) === 3 ? '0' : '8px' }} 0 0">
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td bgcolor="#F2F5F1" style="background:#F2F5F1;border-radius:12px;padding:12px 10px 12px 14px">
                                    <div style="{{ $heading }}font-size:24px;line-height:1.2">{{ num($number) }}</div>
                                    <div style="font-size:13px;line-height:1.4;overflow-wrap:anywhere">{!! str_replace('telefonnummer', 'telefon&shy;nummer', e(Str::after(Format::actions([$name => $number]), ' '))) !!}</div>
                                </td></tr></table>
                            </td>
                        @endforeach
                        @for ($empty = count($row); $empty < 3; $empty++)<td width="33%">&nbsp;</td>@endfor
                    </tr>
                @endforeach
            </table>
            @isset($report->kinds['phone'])<p style="{{ $small }}">Et trykk på telefonnummeret betyr ikke alltid at samtalen ble gjennomført.</p>@endisset
        @endif

        @if ($report->searchTerms)
            <h2 style="{{ $label }}margin:26px 0 4px">Dette søkte de på i Google</h2>
            <table width="100%" cellpadding="0" cellspacing="0" style="font-size:15px">
                <tr><th align="left" style="{{ $column }}width:62%">Søkeord</th><th align="right" style="{{ $column }}width:16%">Klikk</th><th align="right" style="{{ $column }}width:22%">Visninger</th></tr>
                @foreach ($report->searchTerms as $term)
                    <tr><td style="padding:9px 8px 9px 0;{{ $line($loop->last) }}">{{ $term['term'] }}</td>
                        <td align="right" style="padding:9px 0;font-weight:600;{{ $line($loop->last) }}">{{ num($term['clicks']) }}</td>
                        <td align="right" style="padding:9px 0;{{ $line($loop->last) }}">{{ num($term['impressions']) }}</td></tr>
                @endforeach
            </table>
        @endif

        @if ($report->devices || $report->cities)
            <h2 style="{{ $label }}margin-top:26px">Hvem var de?</h2>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
                @if ($report->devices)
                    <td class="half" width="50%" valign="top" style="padding:0 {{ $report->cities ? '6px' : '0' }} 0 0">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="border:1px solid #E3E8E4;border-radius:12px;padding:14px 16px;font-size:15px;line-height:1.5">
                            <div style="margin-bottom:6px;font-size:13px;color:#52635D">De brukte</div>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:8px"><tr>
                                @foreach (array_values($report->devices) as $place => $share)
                                    <td width="{{ max(2, (int) round($share * 100)) }}%" bgcolor="{{ ['#0F6B50', '#6FB89F', '#C9DDD5'][$place] }}" style="height:12px;line-height:12px;font-size:1px;background:{{ ['#0F6B50', '#6FB89F', '#C9DDD5'][$place] }};{{ $loop->first ? '' : 'border-left:2px solid #ffffff;' }}">&nbsp;</td>
                                @endforeach
                            </tr></table>
                            @foreach ($report->devices as $device => $share)
                                <div><b style="font-weight:600">{{ Format::percent($share) }}</b> {{ mb_strtolower($device) === 'pc' ? 'PC' : mb_strtolower($device) }}</div>
                            @endforeach
                        </td></tr></table>
                    </td>
                @endif
                @if ($report->cities)
                    <td class="half" width="50%" valign="top" style="padding:0 0 0 {{ $report->devices ? '6px' : '0' }}">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="border:1px solid #E3E8E4;border-radius:12px;padding:14px 16px;font-size:15px;line-height:1.5">
                            <div style="margin-bottom:6px;font-size:13px;color:#52635D">De var i</div>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:15px;line-height:1.5">
                                @foreach ($report->cities as $city => $visitors)
                                    <tr><td>{{ $city }}</td><td align="right" style="font-weight:600">{{ num($visitors) }}</td></tr>
                                @endforeach
                            </table>
                        </td></tr></table>
                    </td>
                @endif
            </tr></table>
        @endif
    @endif

    @if ($report->tip)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:26px"><tr><td style="background:#FFF9DC;border-radius:12px;padding:18px 20px">
            <h2 style="{{ $label }}color:#14312A;margin-bottom:6px">{{ $period }} vink</h2><p style="{{ $text }}font-size:15px">{{ $report->tip }}</p></td></tr></table>
    @endif

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:26px"><tr><td style="background:#0F6B50;border-radius:10px"><a href="{{ $link }}" style="display:inline-block;padding:13px 22px;color:#ffffff;font-weight:600;font-size:15px;text-decoration:none">Åpne dashbordet</a></td></tr></table>
    @if ($unsubscribe)<p style="{{ $small }}">Lenken er din egen og virker uten innlogging, så ikke send den videre.</p>@endif
    <p style="{{ $text }}margin-top:26px">Hilsen {{ $account->senderName() }}</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:26px"><tr><td bgcolor="#F2F5F1" style="background:#F2F5F1;border-radius:12px;padding:16px 20px;font-size:14px;line-height:1.55;color:#3D4F49">
        <b style="font-weight:600;color:#14312A">Vi tar vare på dem som besøker deg.</b> Du får vite hvordan nettsiden gjør det, uten at noen blir overvåket. Tallene er laget med GDPR og privatliv i tankene: ingen informasjonskapsler, ingen lagrede IP-adresser, og alt ligger i Norge.
        @unless ($account->hasWhiteLabel())<a href="{{ route('privacy') }}" style="color:#0F6B50">Slik gjør vi det</a>@endunless
    </td></tr></table>
</td></tr>
@if ($unsubscribe)
    <tr><td style="padding:16px 8px;font-size:12px;line-height:1.6;color:#52635D">Du får denne e-posten fordi du følger {{ $site->name }}. <a href="{{ $unsubscribe }}" style="color:#0F6B50">Meld deg av</a></td></tr>
@endif
</table>
</td></tr></table>
</body></html>
