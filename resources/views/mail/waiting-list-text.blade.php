{!! $entry->email !!} satte seg på ventelisten til {!! config('app.name') !!}.

Nettside: {!! $entry->website ?? 'ikke oppgitt' !!}
På ventelisten nå: {{ $count }}

Svarer du på denne e-posten, går svaret til {!! $entry->email !!}.
