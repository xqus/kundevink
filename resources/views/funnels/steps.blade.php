{{--
    The steps side by side, over an area that falls from one step to the next. On narrow screens
    the steps are under each other and the area falls sideways, so both shapes are drawn.
    Expects $steps (from FunnelStats), $period, $name and $titles.
--}}
@php
    use App\Support\Format;

    $compared = $steps->first()->before && $steps->first()->before->visits ? $period->previous() : null;
    $height = fn (float $share) => round($share * 100, 2);
    $change = fn (string $metric, float $now, float $before) => $period->isOnlyToday() ? null : App\Stats\Chart::change($metric, $now, $before);
@endphp
@if ($compared)
    <p class="legend" aria-hidden="true"><span><i></i>{{ $period->label() }}</span><span><i class="before"></i>{{ App\Support\Period::COMPARISONS[$period->comparison] }}, {{ $compared->range() }}</span></p>
@endif
<div class="funnel-scroll" tabindex="0" role="group" aria-label="Stegene i trakten">
    <ol class="funnel">
        @foreach ($steps as $row)
            @php
                $next = $steps->get($loop->index + 1);
                $before = $compared ? $row->before : null;
                $page = $row->step->kind === App\Models\FunnelStep::PAGE ? $row->step->pattern() : null;
                $shapes = [[$height($row->share), $height(($next ?? $row)->share), 'now']];
                if ($before) {
                    $shapes[] = [$height($before->share), $height(($next ?? $row)->before->share), 'before'];
                }
            @endphp
            <li>
                <div class="funnel-name"><span class="funnel-number" aria-hidden="true">{{ $loop->iteration }}</span><span><strong>{{ $name($row->step) }}</strong>@if ($page !== null && ($row->step->goal || $titles[$page] !== $page))<br><span class="small muted">{{ $page }}</span>@endif</span></div>
                <div class="funnel-figures"><dl>
                    <div><dt>Besøk</dt><dd><strong class="big">{{ num($row->visits) }}</strong>@if ($before) <span class="muted"><span class="sr-only">før: </span>{{ num($before->visits) }}</span> @if ($diff = $change('visits', $row->visits, $before->visits))<span @class(['up' => $diff['up'] === true, 'down' => $diff['up'] === false])>{{ $diff['text'] }}</span>@endif @endif</dd>
                        <dd class="muted">{{ $loop->first ? 'startet trakten' : ($steps->first()->visits ? Format::percent($row->share, 1).' av de som startet' : '') }}</dd></div>
                    @if ($next)
                        <div><dt>Gikk videre</dt><dd><strong>{{ $next->kept === null ? '–' : Format::percent($next->kept, 1) }}</strong>@if ($before && $next->before->kept !== null) <span class="muted"><span class="sr-only">før: </span>{{ Format::percent($next->before->kept, 1) }}</span> @if ($next->kept !== null && $diff = $change('share', $next->kept * 100, $next->before->kept * 100))<span @class(['up' => $diff['up'] === true, 'down' => $diff['up'] === false])>{{ $diff['text'] }}</span>@endif @endif</dd></div>
                        <div><dt>Falt fra</dt><dd><strong>{{ num($next->lost) }}</strong>@if ($before) <span class="muted"><span class="sr-only">før: </span>{{ num($next->before->lost) }}</span>@endif</dd></div>
                    @endif
                </dl></div>
                <div @class(['funnel-area', 'last' => ! $next]) aria-hidden="true">
                    @foreach (['across', 'down'] as $way)
                        <svg class="{{ $way }}" viewBox="0 0 100 100" preserveAspectRatio="none">
                            @foreach (array_reverse($shapes) as [$from, $to, $when])
                                @php([$start, $end] = $way === 'across' ? ['0,'.(100 - $from), '100,'.(100 - $to)] : [$from.',0', $to.',100'])
                                @if ($when === 'now')<polygon points="{{ $start }} {{ $end }} {{ $way === 'across' ? '100,100 0,100' : '0,100 0,0' }}" />@endif
                                <polyline class="{{ $when }}" points="{{ $start }} {{ $end }}" />
                            @endforeach
                        </svg>
                    @endforeach
                </div>
            </li>
        @endforeach
    </ol>
</div>
