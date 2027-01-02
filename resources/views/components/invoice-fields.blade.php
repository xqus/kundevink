{{-- Who the invoice goes to. The same fields for the customer and for us. --}}
@props(['plan' => null, 'name'])
<div class="row">
    <x-field name="invoice_name" label="Navn på fakturaen" :value="$plan?->name ?? $name" />
    <x-field name="invoice_org_number" label="Organisasjonsnummer" :value="$plan?->org_number" inputmode="numeric" />
</div>
<x-field name="invoice_email" type="email" label="E-post for faktura" :value="$plan?->email" />
<x-field name="invoice_address" label="Adresse" :value="$plan?->address" hint="Gate, postnummer og sted." />
<x-field name="invoice_reference" label="Referanse (valgfritt)" :value="$plan?->reference" hint="For eksempel et bestillingsnummer eller navnet på den som skal godkjenne." />
