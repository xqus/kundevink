<x-base title="Meld av mandagsmailen">
    <main class="auth">
        <x-logo :account="$recipient->site->account" href="#" />
        <div class="card">
            @if ($recipient->unsubscribed_at)
                <h1 style="font-size: 26px">Du er meldt av</h1>
                <p>{{ $recipient->email }} får ikke flere e-poster om {{ $recipient->site->domain }}.</p>
            @else
                <h1 style="font-size: 26px">Vil du slutte å få mandagsmailen?</h1>
                <p>Den om {{ $recipient->site->domain }}, til {{ $recipient->email }}. Lenken til dashbordet slutter også å virke.</p>
                <form method="post">@csrf<button class="btn">Meld meg av</button></form>
            @endif
        </div>
    </main>
</x-base>
