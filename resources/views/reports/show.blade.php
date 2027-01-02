@php($manages = auth()->user()->manages($site))
<x-app title="Mandagsmail" :site="$site">
    <div class="head"><div><h1>Mandagsmail</h1><p>En kort e-post mandag morgen: hvor mange kundevink nettsiden ga, hvor de kom fra, og høyst ett vink.</p></div></div>
    <div class="pair">
        <div>
            @if ($manages)
                <form class="card" method="post" action="{{ route('reports.update', $site) }}">
                    @csrf @method('patch')
                    <h2>Hvor ofte</h2>
                    <fieldset class="stack" style="gap: 8px">
                        <legend class="sr-only">Hvor ofte</legend>
                        @foreach (['weekly' => 'Hver mandag', 'monthly' => 'Første mandag i måneden, passer når det kommer få henvendelser', 'off' => 'Ikke send'] as $key => $label)
                            <label class="check"><input type="radio" name="report_frequency" value="{{ $key }}" @checked($site->report_frequency === $key)><span>{{ $label }}</span></label>
                        @endforeach
                    </fieldset>
                    <div><button class="btn">Lagre</button></div>
                </form>

                <section class="card">
                    <h2>Mottakere</h2>
                    @if ($recipients->isEmpty())
                        <p class="muted">Ingen får mandagsmailen ennå.</p>
                    @else
                        <table class="list"><tbody>
                            @foreach ($recipients as $recipient)
                                <tr><th scope="row" style="overflow-wrap: anywhere">{{ $recipient->email }}@if ($recipient->name)<br><span class="small muted">{{ $recipient->name }}</span>@endif</th>
                                    <td class="num">@if ($recipient->unsubscribed_at)<span class="muted small">Har meldt seg av</span>@else
                                        <form method="post" action="{{ route('reports.recipients.destroy', [$site, $recipient]) }}">@csrf @method('delete')<button class="btn plain" aria-label="Fjern {{ $recipient->email }}">Fjern</button></form>@endif</td></tr>
                            @endforeach
                        </tbody></table>
                    @endif
                    <form class="stack" method="post" action="{{ route('reports.recipients.store', $site) }}">
                        @csrf
                        <x-field name="email" type="email" label="E-post" required />
                        <x-field name="name" label="Navn (valgfritt)" />
                        <div><button class="btn">Legg til mottaker</button></div>
                    </form>
                    <p class="small muted">Lenken i e-posten åpner dashbordet uten innlogging. Den virker til mottakeren fjernes eller melder seg av.</p>
                </section>
            @endif

            <section class="card" id="earlier">
                <h2>Tidligere vink</h2>
                @forelse ($earlierTips as $week => $text)
                    <p><strong>{{ $week }}</strong><br>{{ $text }}</p>
                @empty
                    <p class="muted">Ingen vink de siste åtte ukene. De kommer når det er nok besøk til å si noe sikkert.</p>
                @endforelse
            </section>
        </div>
        <section class="card">
            <div class="controls"><h2>Slik blir den neste</h2>
                @if ($manages)<form class="end" method="post" action="{{ route('reports.test', $site) }}">@csrf<button class="btn outline">Send en test til meg</button></form>@endif</div>
            <p class="muted">Fra {{ $site->account->senderName() }}. Emne: {{ $report->subject() }}</p>
            <iframe class="frame" src="{{ route('reports.preview', $site) }}" title="Forhåndsvisning av mandagsmailen" sandbox></iframe>
        </section>
    </div>
</x-app>
