# Kundevink

Read README.md first for how tracking, daily totals and reports fit together.

- The interface and all user-facing text are in Norwegian (bokmål). Code, names and comments are in English.
- "Kundevink" is the interface word for one enquiry.
- Never store an IP address or a full user agent, set cookies on a customer's site, or read or write browser storage from `public/k.js`.
- Never write that no consent is needed. The legal basis has not been reviewed by a lawyer.
- `visits` and `events` are partitioned by day: always filter on `day`, and remember that they have no foreign keys.
- Colours and type are variables at the top of `resources/css/app.css`. Light is the default, dark is a choice.
- Before finishing: `vendor/bin/pint`, `php artisan test`, `npm test`.
