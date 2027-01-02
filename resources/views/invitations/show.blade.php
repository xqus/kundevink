@php
    $site = $invitation->site;
    $account = $site->account;
    $forSomeoneElse = $user && ! $invitation->isFor($user);
@endphp
{{-- The same rule as on shared dashboards: with white label, people only see the name of the account. --}}
<x-base :title="'Invitasjon · '.$account->senderName()">
    <main class="auth">
        <x-logo :account="$account" :href="$account->hasWhiteLabel() ? url()->current() : null" />
        <div class="card">
            <h1 style="font-size: 26px">Se tallene for {{ $site->host }}</h1>
            <p><strong>{{ $account->name }}</strong> vil dele statistikken for {{ $site->host }} med deg. Du kan se tallene, men ikke endre noe.</p>
            @if ($forSomeoneElse)
                <p class="notice warn">Invitasjonen er til {{ $invitation->email }}, men du er logget inn med {{ $user->email }}. Logg ut, og åpne lenken i e-posten på nytt.</p>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="btn">Logg ut</button></form>
            @else
                <form class="stack" method="post" action="{{ route('invitation.accept', $token) }}">
                    @csrf
                    @if ($user)
                        <p class="muted small">Nettstedet kommer blant dine egne, merket «Delt med deg». Det koster deg ingenting, og du kan forlate det når du vil.</p>
                        <button class="btn">Godta</button>
                    @else
                        <x-field name="email" type="email" label="Du logger inn med" :value="$invitation->email" readonly autocomplete="username" />
                        <x-field name="name" label="Navn" :value="$invitation->name" required maxlength="100" autocomplete="name" />
                        <x-field name="password" type="password" label="Velg et passord" required minlength="10" autocomplete="new-password" hint="Minst 10 tegn." />
                        <button class="btn">Godta og logg inn</button>
                    @endif
                </form>
                <form method="post" action="{{ route('invitation.decline', $token) }}">@csrf @method('delete')<button class="btn plain">Takk nei</button></form>
            @endif
        </div>
    </main>
</x-base>
