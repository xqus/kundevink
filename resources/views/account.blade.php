<x-app title="Konto">
    <div class="head"><h1>Konto</h1></div>
    <form class="card" method="post" action="{{ route('account.name') }}">
        @csrf @method('patch')
        <h2>Deg</h2>
        <p class="muted">Du logger inn med {{ auth()->user()->email }}.</p>
        <div class="stack narrow"><x-field name="name" label="Navn" :value="auth()->user()->name" required maxlength="100" autocomplete="name" /></div>
        <div><button class="btn">Lagre endringer</button></div>
    </form>
    <form class="card" method="post" action="{{ route('account.password') }}">
        @csrf @method('patch')
        <h2>Bytt passord</h2>
        <div class="row narrow" style="align-items: flex-start"><x-field name="current_password" type="password" label="Passordet du har nå" required autocomplete="current-password" /><x-field name="password" type="password" label="Nytt passord" required minlength="10" autocomplete="new-password" hint="Minst 10 tegn." /></div>
        <div><button class="btn">Bytt passord</button></div>
    </form>
    @if ($sharedSites->isNotEmpty())
        <section class="card" id="shared-sites">
            <h2>Delt med deg</h2>
            <p class="muted">Du kan se tallene for disse nettstedene, men ikke endre noe.@if (auth()->user()->account_id) De koster deg ingenting.@elseif ($sharedSites->count() === 1) Forlater du det siste, slettes også innloggingen din.@endif</p>
            <table class="list cards-on-phone"><thead><tr><th scope="col">Nettsted</th><th scope="col">Delt av</th><th></th></tr></thead><tbody>
                @foreach ($sharedSites as $shared)
                    <tr><th scope="row"><a href="{{ route('dashboard', $shared) }}">{{ $shared->name }}</a></th><td>{{ $shared->account->name }}</td>
                        <td class="num"><form method="post" action="{{ route('account.leave', $shared) }}">@csrf @method('delete')<button class="btn plain" aria-label="Forlat {{ $shared->name }}">Forlat</button></form></td></tr>
                @endforeach
            </tbody></table>
            <p class="small muted">Vil du se et nettsted igjen etterpå, må du bli invitert på nytt. Får du mandagsmailen, melder du deg av nederst i den.</p>
        </section>
    @endif
    {{-- These parts were on this page before they moved to "Firma". app.js sends old links on. --}}
    @if (auth()->user()->account_id)
        <template data-moved-anchors="{{ json_encode([
            'invoice-details' => route('company').'#invoice-details',
            'white-label' => route('company').'#white-label',
        ]) }}"></template>
    @endif
</x-app>
