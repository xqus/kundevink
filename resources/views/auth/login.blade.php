<x-auth-page title="Logg inn">
    <form class="stack" method="post">
        @csrf
        <x-counted />
        <x-field name="email" type="email" label="E-post" required autofocus autocomplete="username" />
        <x-field name="password" type="password" label="Passord" required autocomplete="current-password" />
        <label class="check"><input type="checkbox" name="remember" value="1"><span>Husk meg på denne maskinen</span></label>
        <button class="btn">Logg inn</button>
    </form>
    <p class="small"><a href="{{ route('password.request') }}">Glemt passordet?</a>@if (config('kundevink.registration')) · <a href="{{ route('register') }}">Opprett konto</a>@endif</p>
    <x-slot:head><x-own-tracking /></x-slot:head>
</x-auth-page>
