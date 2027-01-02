{{-- Neutral on purpose: we no longer know whose invitation it was, and they may not know our name. --}}
<x-base title="Invitasjon">
    <main class="auth">
        <div class="card">
            @if ($declined ?? false)
                <h1 style="font-size: 26px">Du har takket nei</h1>
                <p>Du får ikke tilgang, og lenken virker ikke lenger.</p>
            @else
                <h1 style="font-size: 26px">Invitasjonen gjelder ikke lenger</h1>
                <p>Den er brukt, trukket tilbake eller for gammel. Har du godtatt den før, <a href="{{ route('login') }}">logger du inn</a> som vanlig. Ellers kan du be den som inviterte deg, om å sende en ny.</p>
            @endif
        </div>
    </main>
</x-base>
