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
    {{-- These parts were on this page before they moved to "Firma". app.js sends old links on. --}}
    @if (auth()->user()->account_id)
        <template data-moved-anchors="{{ json_encode([
            'invoice-details' => route('company').'#invoice-details',
            'white-label' => route('company').'#white-label',
        ]) }}"></template>
    @endif
</x-app>
