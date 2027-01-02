<x-auth-page title="Takk, du står på ventelisten">
    <p>Vi skriver til deg når du kan få en konto. Du trenger ikke gjøre noe mer.</p>
    @if ($contact = config('product.contact_email'))<p class="muted">Har du spørsmål, eller vil du av listen? Skriv til <a href="mailto:{{ $contact }}">{{ $contact }}</a>.</p>@endif
    <a class="btn" href="{{ route('landing') }}">Til forsiden</a>
    <x-slot:head><x-own-tracking /></x-slot:head>
</x-auth-page>
