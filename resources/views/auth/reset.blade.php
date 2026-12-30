<x-auth-page title="Velg passord">
    <form class="stack" method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @if ($invitation)<input type="hidden" name="invitation" value="1">@endif
        <x-field name="email" type="email" label="E-post" :value="$email" required readonly autocomplete="username" />
        <x-field name="password" type="password" label="Nytt passord" required autofocus minlength="10" autocomplete="new-password" hint="Minst 10 tegn." />
        <button class="btn">Lagre og logg inn</button>
    </form>
</x-auth-page>
