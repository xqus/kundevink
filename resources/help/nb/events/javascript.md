---
title: Tell fra JavaScript
search: Tell hendelser fra JavaScript med siteEvent()
summary: For bookingløsninger, chatter og annet som ikke er en vanlig lenke eller et vanlig skjema.
---
Noen ting skjer i kode: en bookingløsning bekrefter en time, en chat åpnes, en kalkulator regner ut en pris. Da teller du med `siteEvent()`.

## Et kundevink {#lead}

```js
window.siteEvent && siteEvent('Booket time', { lead: true });
```

## En annen hendelse {#other-event}

```js
window.siteEvent && siteEvent('Spilte film');
```

Uten `lead: true` havner den under «Andre hendelser». Du kan likevel lage et [mål](help:events/goals) av den, og se hvordan de besøkende kom dit.

## Med egne opplysninger {#with-meta}

```js
window.siteEvent && siteEvent('Booket time', { lead: true, meta: { avdeling: 'Bergen', tjeneste: 'Klipp' } });
```

Mer om dette i [Meta](help:events/meta).

## Hvorfor `window.siteEvent &&` foran? {#why-the-guard}

Noen besøkende blokkerer statistikk. Da finnes ikke `siteEvent`, og uten sjekken ville koden din stoppe med en feil. Med sjekken skjer det bare ingenting.

## Kall som kommer før koden er lastet {#queue}

Kodelinjen lastes med `defer`, altså etter at siden er lest. Må du telle noe før det, kan du legge kallene i kø. Denne lille biten i `<head>` gjør `siteEvent` trygg å bruke med en gang:

```html
<script>window.siteEvent = window.siteEvent || function () { (siteEvent.q = siteEvent.q || []).push(arguments); };</script>
```

Kallene sendes når koden er klar.

## Eksempler {#examples}

### Et skjema som sendes med egen kode {#custom-form}

```js
const response = await fetch('/send', { method: 'POST', body: data });
if (response.ok) {
    window.siteEvent && siteEvent('Sendte skjema', { lead: true });
}
```

Tell etter at sendingen gikk bra, så får du ikke med forsøk som feilet.

### En bookingløsning som gir beskjed {#booking}

Mange bookingløsninger sender en melding til nettsiden når en time er bestilt. Hvordan det ser ut, står i dokumentasjonen til løsningen. Mønsteret er dette:

```js
window.addEventListener('message', (event) => {
    if (event.origin === 'https://booking.example' && event.data?.type === 'booked') {
        window.siteEvent && siteEvent('Booket time', { lead: true });
    }
});
```

## Greit å vite {#good-to-know}

- Samme navn telles én gang per besøk som kundevink. Du trenger ikke passe på doble kall selv.
- Sider som er holdt utenfor med `data-pages`, sender ingenting om seg selv. Et kall derfra telles, men knyttes til den siste siden som fikk telles. Se [Innlogging og apper](help:troubleshooting/logins-and-apps).
- Ikke send navn, e-postadresser, telefonnumre eller annet som peker på en person.
