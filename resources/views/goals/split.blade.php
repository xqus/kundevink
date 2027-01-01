{{-- Tabs with the visits that reached the goal, split by one thing at a time. Expects $split, $title and $id. --}}
<section class="card goal-split" style="gap: 10px">
    <h2>{{ $title }}</h2>
    <div class="tabs" role="tablist" data-panes aria-label="{{ $title }}">
        @foreach ($split as $dimension => $rows)
            <button role="tab" id="tab-{{ $dimension }}" aria-controls="pane-{{ $dimension }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? 0 : -1 }}">{{ $dimension === 'entry' ? 'Første side' : App\Stats\Dimension::LABELS[$dimension][1] }}</button>
        @endforeach
    </div>
    @foreach ($split as $dimension => $rows)
        <div role="tabpanel" id="pane-{{ $dimension }}" aria-labelledby="tab-{{ $dimension }}" @if (! $loop->first) hidden @endif>
            @php($max = max(1, $rows->max('reached') ?? 1))
            <div class="scroll"><table class="bars warm">
                <thead><tr><th scope="col">{{ App\Stats\Dimension::LABELS[$dimension][0] }}</th><th scope="col" class="num">Nådde målet</th><th scope="col" class="num">Av besøkene</th></tr></thead>
                <tbody>
                    @foreach ($rows as $item)
                        <tr style="--w: {{ round($item->reached / $max * 100, 1) }}%">
                            <th scope="row" title="{{ $label = App\Support\Format::value($dimension, $item->value) }}">@if (App\Support\Symbol::has($dimension))<x-symbol :dimension="$dimension === 'city' ? 'country' : $dimension" :value="$dimension === 'city' ? $item->country : $item->value" /> @endif{{ $dimension === 'campaign' && $item->value === '' ? 'Ingen kampanje' : $label }}</th>
                            <td class="num"><strong>{{ num($item->reached) }}</strong></td>
                            <td class="num">{{ App\Support\Format::percent($item->share, 1) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        </div>
    @endforeach
</section>
