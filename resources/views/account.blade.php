<x-app title="Konto">
    <div class="head"><h1>Konto</h1></div>
    @if ($account)
        <form class="card" method="post" action="{{ route('account.update') }}" enctype="multipart/form-data">
            @csrf @method('patch')
            <h2>{{ $account->isAgency() ? 'Byrået' : 'Bedriften' }}</h2>
            @if ($account->isAgency())<p>Kundene ser navnet og logoen i mandagsmailen og øverst i dashbordet.</p>@endif
            <div class="stack narrow">
                <x-field name="name" label="Navn" :value="$account->name" required />
                <x-field name="reply_to" type="email" label="Svaradresse" :value="$account->reply_to" hint="Hit går svarene når noen svarer på mandagsmailen." />
                @if ($account->isAgency())
                    @if ($account->logo_path)<div><img src="{{ Storage::disk('public')->url($account->logo_path) }}" alt="Logoen til {{ $account->name }}" style="max-height: 56px; max-width: 220px"></div>@endif
                    <x-field name="logo" type="file" :label="$account->logo_path ? 'Bytt logo' : 'Logo'" accept="image/png,image/jpeg" hint="PNG eller JPG, høyst 1 MB. Den vises på hvit og lys grå bakgrunn." />
                @endif
            </div>
            <div class="controls"><button class="btn">Lagre endringer</button>
                @if ($account->logo_path)<button class="btn plain" form="fjern-logo">Fjern logoen</button>@endif</div>
        </form>
        @if ($account->logo_path)<form id="fjern-logo" method="post" action="{{ route('account.logo.remove') }}">@csrf @method('delete')</form>@endif

        <section class="card">
            <h2>Kolleger</h2>
            <p class="muted">Alle her ser og kan endre alle nettstedene. @if ($account->isAgency())<a href="{{ route('help.article', ['agencies', 'colleagues']) }}">Slik legger du til en kollega</a>@endif</p>
            <table class="list"><tbody>
                @foreach ($users as $user)
                    <tr><th scope="row">{{ $user->name }}<br><span class="small muted">{{ $user->email }}</span></th>
                        <td class="num">@if (! $user->is(auth()->user()))<form method="post" action="{{ route('account.users.remove', $user) }}">@csrf @method('delete')<button class="btn plain" aria-label="Fjern {{ $user->name }}">Fjern</button></form>@else<span class="muted small">Deg</span>@endif</td></tr>
                @endforeach
            </tbody></table>
            <form class="stack narrow" method="post" action="{{ route('account.invite') }}">
                @csrf
                <div class="row"><x-field name="invite_name" label="Navn" required /><x-field name="email" type="email" label="E-post" required /></div>
                <div><button class="btn">Inviter kollega</button></div>
            </form>
        </section>
    @endif
    <form class="card" method="post" action="{{ route('account.password') }}">
        @csrf @method('patch')
        <h2>Bytt passord</h2>
        <div class="row narrow"><x-field name="current_password" type="password" label="Passordet du har nå" required autocomplete="current-password" /><x-field name="password" type="password" label="Nytt passord" required minlength="10" autocomplete="new-password" hint="Minst 10 tegn." /></div>
        <div><button class="btn">Bytt passord</button></div>
    </form>
</x-app>
