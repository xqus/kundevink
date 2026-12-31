<x-app title="Legg til nettsted">
    <div class="head"><h1>Legg til nettsted</h1></div>
    <form class="card narrow" method="post" action="{{ route('sites.store') }}">
        @csrf
        <x-field name="name" :label="$account->isAgency() ? 'Navn på kunden' : 'Navn på bedriften eller nettstedet'" required maxlength="100" autofocus hint="Står i mandagsmailen, for eksempel «Eksempel Rørlegger AS»." />
        <x-field name="domain" label="Nettadresse" required placeholder="eksempel.no" autocapitalize="none" spellcheck="false" hint="Underdomener telles med." />
        <div><button class="btn">Legg til og hent sporingskode</button></div>
    </form>
</x-app>
