<x-app title="Legg til nettsted">
    <div class="head"><h1>Legg til nettsted</h1></div>
    <form class="card narrow" method="post" action="{{ route('sites.store') }}">
        @csrf
        <x-field name="name" label="Navn på bedriften eller nettstedet" required maxlength="100" autofocus hint="Står øverst i dashbordet og i mandagsmailen, for eksempel «Eksempel Rørlegger AS»." />
        <x-field name="domain" label="Nettadresse" required placeholder="eksempel.no" autocapitalize="none" spellcheck="false" hint="Underdomener telles med." />
        <x-timezone-field value="Europe/Oslo" detect>Byen som er nærmest dem nettstedet er for. Bestemmer når en dag begynner, og når mandagsmailen kommer.</x-timezone-field>
        <label class="check"><input type="checkbox" name="report" value="1" @checked(session()->hasOldInput() ? old('report') : $wantsReport)><span>Send mandagsmailen til meg<br><span class="muted small">Til {{ auth()->user()->email }}. Du kan legge til flere mottakere etterpå.</span></span></label>
        <div><button class="btn">Legg til og hent sporingskode</button></div>
    </form>
</x-app>
