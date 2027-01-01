{{-- The pages on the way to a goal, on one line. Expects $steps, $titles and $row. --}}
<span class="route">
    @forelse ($steps as $step)
        <span @if ($step !== null) title="{{ $step }}" @endif>{{ $step === null ? '…' : $titles[$step] }}</span><x-icon name="right" />
    @empty
        <span class="muted">Kom rett hit</span><x-icon name="right" />
    @endforelse
    <span class="tag">{{ App\Support\Format::action($row->name) }}</span>
</span>
