<x-auth-page title="Velg nytt passord">
    <form class="stack" method="post">
        @csrf
        <x-field name="email" type="email" label="E-post" required autofocus autocomplete="username" />
        <button class="btn">Send meg en lenke</button>
    </form>
    <p class="small"><a href="{{ route('login') }}">Tilbake til innlogging</a></p>
</x-auth-page>
