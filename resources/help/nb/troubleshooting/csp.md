---
title: Sikkerhetsregler (CSP)
search: Content Security Policy (CSP) blokkerer sporingskoden
summary: Bruker nettsiden din Content-Security-Policy, må den tillate kodelinjen og treffene. Slik gjør du det.
---
*Content-Security-Policy*, forkortet CSP, er regler en nettside setter for hva nettleseren får laste og kjøre. Det er et godt sikkerhetstiltak. Det betyr også at ny kode må slippes inn med vilje.

De fleste små nettsider har ingen slike regler. Da kan du hoppe over denne siden.

## Slik ser du om det er årsaken

Åpne utviklerverktøyet (F12) og velg **Konsoll**. Ser du en melding som ligner denne, er det CSP som stopper oss:

```text
Refused to load the script 'https://%adresse%/k.js' because it violates the following Content Security Policy directive: "script-src 'self'"
```

## To ting må tillates

| Direktiv | Må tillate | Hvorfor |
| --- | --- | --- |
| `script-src` | `https://%adresse%` | For å laste kodelinjen. |
| `connect-src` | `https://%adresse%` | For å sende treffene. |

Et eksempel på en regel der begge er med:

```text
Content-Security-Policy: default-src 'self'; script-src 'self' https://%adresse%; connect-src 'self' https://%adresse%
```

Legg adressen til i reglene du allerede har. Ikke bytt ut hele regelen med eksempelet.

## Med nonce

Bruker nettsiden en *nonce*, en kode som er ny for hver sidevisning, setter du den på kodelinjen slik du gjør med annen kode. Da trenger du ikke føre opp adressen i `script-src`. `connect-src` må fortsatt tillate den.

```html
<script defer nonce="NONCE" src="https://%adresse%/k.js" data-site="ID"></script>
```

## Hvor reglene settes

Reglene kan stå tre steder:

- i innstillingene på serveren eller webhotellet
- i et sikkerhetstillegg i publiseringsverktøyet
- i en `<meta http-equiv="Content-Security-Policy">` i toppen av siden

Vet du ikke hvor, spør den som drifter nettsiden.

## Andre regler som kan stoppe oss

- **En brannmur eller et sikkerhetstillegg** som blokkerer ukjente skript.
- **Et samtykkeverktøy** som holder tilbake all kode fra andre adresser til den besøkende har svart. Da må kodelinjen legges til i verktøyet.

## Sjekk etterpå

Last siden på nytt med konsollen åpen. Meldingen skal være borte, og under **Nettverk** skal du se `k.js` og `h`. Se [Ingen besøk i dashbordet](help:troubleshooting/no-visits#4-blir-treffet-sendt).
