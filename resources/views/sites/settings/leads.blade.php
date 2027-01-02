<x-site-settings title="Hva som telles" :site="$site">
    <section class="card" id="actions">
        <h2>Hva som telles som kundevink</h2>
        <p>Trykk på telefonnummer og e-post, og skjemaer som sendes, telles av seg selv. Alt annet kan du merke selv.</p>
        <ul class="links">
            <li><a href="{{ route('help.article', ['events', 'counted-automatically']) }}">Dette telles av seg selv</a></li>
            <li><a href="{{ route('goals.create', $site) }}">Lag et mål, for eksempel når noen åpner takkesiden</a></li>
            <li><a href="{{ route('help.article', ['events', 'mark-your-own']) }}">Tell andre knapper, lenker, skjemaer og takkesider</a></li>
            <li><a href="{{ route('help.article', ['events', 'javascript']) }}">Tell fra JavaScript, for eksempel en booking eller chat</a></li>
            <li><a href="{{ route('help.article', ['events', 'meta']) }}">Send med egne opplysninger, som avdeling eller tjeneste</a></li>
            <li><a href="{{ route('help.article', ['troubleshooting', 'missing-leads']) }}">Mangler det et kundevink?</a></li>
        </ul>

        <h3>Telles av seg selv</h3>
        <p class="muted small">Her velger du selv. Endringer gjelder også de siste {{ config('product.retention_days') }} dagene. Eldre tall blir stående.</p>
        <table class="list cards-on-phone" id="automatic">
            <thead><tr><th scope="col">Handling</th><th scope="col" class="num">Siste {{ config('product.retention_days') }} dager</th><th scope="col">Teller som</th></tr></thead>
            <tbody>
                @foreach ($actions as $action)
                    <tr>
                        <th scope="row">{{ App\Support\Format::action($action->name) }}</th>
                        <td class="num" data-label="Antall">{{ num($action->total) }}</td>
                        <td><form method="post" action="{{ route('settings.action', $site) }}">
                            @csrf @method('patch')
                            <input type="hidden" name="name" value="{{ $action->name }}">
                            <div class="field"><select name="is_lead" aria-label="{{ App\Support\Format::action($action->name) }} teller som" data-submit-on-change style="min-width: 170px">
                                <option value="1" @selected($action->is_lead)>Kundevink</option>
                                <option value="0" @selected(! $action->is_lead)>Annen hendelse</option>
                            </select></div>
                        </form></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h3>Merket i nettsiden</h3>
        @if ($marked->isEmpty())
            <p class="muted">Ingen ennå. Hendelser du merker selv, dukker opp her etter første gang.</p>
        @else
            <p class="muted small">Koden på nettsiden avgjør. Hendelser med <code>data-site-lead</code> er kundevink.</p>
            <table class="list cards-on-phone" id="marked">
                <thead><tr><th scope="col">Hendelse</th><th scope="col" class="num">Siste {{ config('product.retention_days') }} dager</th><th scope="col">Teller som</th></tr></thead>
                <tbody>
                    @foreach ($marked as $action)
                        <tr>
                            <th scope="row">{{ App\Support\Format::action($action->name) }}</th>
                            <td class="num" data-label="Antall">{{ num($action->total) }}</td>
                            <td data-label="Teller som">{{ $action->is_lead ? 'Kundevink' : 'Annen hendelse' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</x-site-settings>
