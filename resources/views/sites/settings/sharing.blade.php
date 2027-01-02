<x-site-settings title="Del statistikken" :site="$site">
    <section class="card" id="share">
        <h2>Del statistikken</h2>

        <h3>Med en lenke</h3>
        @if ($site->share_token)
            <p>Alle som har lenken, ser dashbordet for {{ $site->host }} uten å logge inn. De kan ikke endre noe.</p>
            <x-code :code="route('shared', $site->share_token)" />
            <form method="post" action="{{ route('settings.unshare', $site) }}">@csrf @method('delete')<button class="btn outline">Slå av lenken</button></form>
        @else
            <p>Den som får lenken, ser dashbordet uten å logge inn. Du kan slå den av når du vil.</p>
            <form method="post" action="{{ route('settings.share', $site) }}">@csrf<button class="btn outline">Lag en lenke</button></form>
        @endif

        <h3 id="clients">Med egen innlogging</h3>
        <p>Den du inviterer, ser dashbordet, kundevink og økter for {{ $site->host }}, men ikke de andre nettstedene dine. De kan ikke endre noe. De får en e-post, og må godta før de ser noe.@if ($site->account->hasWhiteLabel()) Øverst står {{ $site->account->logo_path ? 'logoen til ' : '' }}{{ $site->account->name }}, ikke {{ config('app.name') }}.@endif</p>
        @if ($clients->isNotEmpty() || $invitations->isNotEmpty())
            <table class="list cards-on-phone"><thead><tr><th scope="col">Navn</th><th scope="col">E-post</th><th scope="col">Status</th><th></th></tr></thead><tbody>
                @foreach ($clients as $client)
                    <tr><th scope="row">{{ $client->name }}</th><td>{{ $client->email }}</td><td><span class="status">Har tilgang</span></td>
                        <td class="num"><form method="post" action="{{ route('settings.clients.destroy', [$site, $client]) }}">@csrf @method('delete')<button class="btn plain" aria-label="Fjern tilgangen til {{ $client->name }}">Fjern tilgang</button></form></td></tr>
                @endforeach
                @foreach ($invitations as $invitation)
                    <tr><th scope="row">{{ $invitation->name }}</th><td>{{ $invitation->email }}</td>
                        <td><span class="status {{ $invitation->isExpired() ? 'silent' : 'waiting' }}">{{ $invitation->isExpired() ? 'Lenken er utløpt' : 'Venter på svar' }}</span></td>
                        <td class="num"><div class="row-actions">
                            <form method="post" action="{{ route('settings.invitations.resend', [$site, $invitation->id]) }}">@csrf<button class="btn plain" aria-label="Send invitasjonen til {{ $invitation->name }} på nytt">Send på nytt</button></form>
                            <form method="post" action="{{ route('settings.invitations.destroy', [$site, $invitation->id]) }}">@csrf @method('delete')<button class="btn plain" aria-label="Trekk tilbake invitasjonen til {{ $invitation->name }}">Trekk tilbake</button></form>
                        </div></td></tr>
                @endforeach
            </tbody></table>
        @endif
        <form class="stack narrow" method="post" action="{{ route('settings.clients.store', $site) }}">
            @csrf
            <div class="row"><x-field name="name" id="client-name" label="Navn" :value="''" required /><x-field name="email" id="client-email" type="email" label="E-post" required /></div>
            <label class="check"><input type="checkbox" name="report" value="1"><span>Send også mandagsmailen til denne personen, når invitasjonen er godtatt</span></label>
            <div><button class="btn">Inviter</button></div>
        </form>
    </section>
</x-site-settings>
