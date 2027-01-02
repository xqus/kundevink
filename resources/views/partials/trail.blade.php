{{-- What happened in one session, in order. Expects $trail, $titles and $site. $current is the id of the event the page is about. --}}
<ol class="steps-taken">
    @foreach ($trail as $event)
        @php($place = App\Tracking\Meta::read($event->meta)[App\Tracking\Meta::PLACE] ?? null)
        <li @if ($event->id === ($current ?? null)) aria-current="true" @endif>
            <span class="muted">{{ Carbon\Carbon::parse($event->occurred_at)->timezone($site->timezone)->format('H.i') }}</span>
            <span>
                @if ($event->kind === 'pageview')
                    Åpnet {{ $titles[$event->path] }}
                @elseif ($event->kind === 'repeat')
                    {{ App\Support\Format::action($event->name) }} igjen
                @elseif (! $event->is_lead)
                    {{ App\Support\Format::action($event->name) }}
                @elseif ($event->id === ($current ?? null))
                    <span class="tag">{{ App\Support\Format::action($event->name) }}</span>
                @else
                    <a href="{{ route('leads.show', [$site, $event->day, $event->id]) }}"><span class="tag">{{ App\Support\Format::action($event->name) }}</span></a>
                @endif
                @if ($place !== null)
                    <span class="where">@include('partials.meta-value', ['key' => App\Tracking\Meta::PLACE, 'text' => $place])</span>
                @endif
            </span>
        </li>
    @endforeach
</ol>
