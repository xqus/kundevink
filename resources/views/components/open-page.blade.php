@props(['site', 'path'])
{{-- Opens the page itself. Without a referrer, so that the visit does not seem to come from us. --}}
<a class="open-page" href="{{ $site->pageUrl($path) }}" target="_blank" rel="noopener noreferrer" title="Åpne siden i en ny fane" aria-label="Åpne {{ $path }} i en ny fane"><x-icon name="open" /></a>
