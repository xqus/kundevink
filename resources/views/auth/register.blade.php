<x-auth-page :title="'Kom i gang med '.config('app.name')">
    <form class="stack" method="post">
        @csrf
        <x-counted />
        <fieldset class="stack" style="gap: 6px">
            <legend class="sr-only">Hvem er kontoen for?</legend>
            <label class="check"><input type="radio" name="type" value="standalone" @checked(old('type', request('for') === 'byra' ? 'agency' : 'standalone') === 'standalone')><span>Vi har egen nettside</span></label>
            <label class="check"><input type="radio" name="type" value="agency" @checked(old('type', request('for') === 'byra' ? 'agency' : '') === 'agency')><span>Vi er et webbyrå med kunder</span></label>
        </fieldset>
        <x-field name="company" label="Bedrift eller byrå" required autocomplete="organization" />
        <x-field name="name" label="Navnet ditt" required autocomplete="name" />
        <x-field name="email" type="email" label="E-post" required autocomplete="username" />
        <x-field name="password" type="password" label="Passord" required minlength="10" autocomplete="new-password" hint="Minst 10 tegn." />
        @if (config('kundevink.provider.name'))<p class="small muted">Når du oppretter konto, godtar du <a href="{{ route('terms') }}">vilkårene</a> og <a href="{{ route('dpa') }}">databehandleravtalen</a>.</p>@endif
        <button class="btn">Opprett konto</button>
    </form>
    <p class="small"><a href="{{ route('login') }}">Har du konto? Logg inn</a></p>
    <x-slot:head><x-own-tracking /></x-slot:head>
</x-auth-page>
