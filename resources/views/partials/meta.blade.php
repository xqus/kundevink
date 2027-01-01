{{-- One card for each meta key, with the same columns as the other panels. --}}
<h2 class="section">Meta <span class="small muted">Det som følger med sidevisninger, hendelser og kundevink.@if (! $shared && auth()->user()?->manages($site)) <a href="{{ route('settings', $site) }}#meta">Legg til egne</a>@endif</span></h2>
<div class="grid panels fill">
    @foreach ($meta as $key => $values)
        <section class="card" style="gap: 10px">
            <h3>{{ App\Tracking\Meta::label($key) }}</h3>
            <div class="scroll">
                <table class="bars">
                    <thead><tr><th scope="col">Verdi</th><th scope="col" class="num">Besøkende</th><th scope="col" class="num">Kundevink</th></tr></thead>
                    <tbody>
                        @foreach ($values->take(8) as $row)
                            <tr style="--w: {{ round($row->visitors / $values->max('visitors') * 100, 1) }}%">
                                <th scope="row"><a href="{{ view_url(['filter' => ['meta' => $row->value] + $filters]) }}" title="Vis bare {{ App\Tracking\Meta::text($key, $row->text) }}">@include('partials.meta-value', ['key' => $key, 'text' => $row->text])</a></th>
                                <td class="num">{{ tall($row->visitors) }}</td>
                                <td class="num"><strong>{{ tall($row->kundevink) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($values->count() > 8)<p style="padding: 6px 8px 0"><a href="{{ $detailsUrl('meta') }}">Vis alle</a></p>@endif
        </section>
    @endforeach
</div>
