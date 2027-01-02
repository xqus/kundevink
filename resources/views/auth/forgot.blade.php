<x-auth-page title="Velg nytt passord">
    <form class="stack" method="post">
        @csrf
        <x-field name="email" type="email" label="E-post" required autofocus autocomplete="username" />
        <button class="btn">Send meg en lenke</button>
    </form>
    <x-back href="{{ route('login') }}">Tilbake til innlogging</x-back>
</x-auth-page>
