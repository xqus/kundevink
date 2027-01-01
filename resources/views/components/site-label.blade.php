@props(['site'])
{{-- The name, with the address below it, since two sites can have similar names. --}}
<span>{{ $site->name ?: $site->host }}@if ($site->name && $site->name !== $site->host)<br><span class="small muted">{{ $site->host }}</span>@endif</span>
