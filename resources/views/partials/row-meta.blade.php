{{-- What was sent along with one row in a list. Fetched when the row is opened. --}}
@if ($meta->isEmpty())
    <p class="muted">Ingen meta er sendt med denne i perioden.</p>
@else
    <div class="row-meta">
        @foreach ($meta as $key => $values)
            <table>
                <thead><tr><th scope="col">{{ App\Tracking\Meta::label($key) }}</th><th scope="col" class="num">{{ $actions ? 'Antall' : 'Besøkende' }}</th>@unless ($actions)<th scope="col" class="num">Kundevink</th>@endunless</tr></thead>
                <tbody>
                    @foreach ($values as $row)
                        <tr><th scope="row">@include('partials.meta-value', ['key' => $key, 'text' => $row->text])</th><td class="num">{{ tall($actions ? $row->actions : $row->visitors) }}</td>@unless ($actions)<td class="num">{{ tall($row->kundevink) }}</td>@endunless</tr>
                    @endforeach
                    @if ($actions && ($missing = $total - $values->sum('actions')) > 0)
                        <tr class="muted"><th scope="row">Ikke registrert</th><td class="num">{{ tall($missing) }}</td></tr>
                    @endif
                </tbody>
            </table>
        @endforeach
    </div>
@endif
