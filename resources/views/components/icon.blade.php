@props(['name'])
@php($paths = [
    'expand' => '<path d="M14 4h6v6M20 4l-7 7M10 20H4v-6M4 20l7-7"/>',
    'up' => '<path d="M6 15l6-6 6 6"/>',
    'down' => '<path d="M6 9l6 6 6-6"/>',
    'left' => '<path d="M15 6l-6 6 6 6"/>',
    'right' => '<path d="M9 6l6 6-6 6"/>',
    'refresh' => '<path d="M20 11a8 8 0 0 0-14.5-4.5L4 8M4 4v4h4M4 13a8 8 0 0 0 14.5 4.5L20 16M20 20v-4h-4"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
    'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    'bars' => '<path d="M6 20V10M12 20V4M18 20v-7"/>',
    'line' => '<path d="M3 17l6-6 4 4 8-8"/>',
    'sound' => '<path d="M4 9.5v5h3.5L12 18.5v-13L7.5 9.5zM15.5 9a4.2 4.2 0 0 1 0 6M18 6.5a7.8 7.8 0 0 1 0 11"/>',
    'muted' => '<path d="M4 9.5v5h3.5L12 18.5v-13L7.5 9.5zM16 9.5l5 5M21 9.5l-5 5"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>',
    'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.6 2.2c-.8.4-1.1.9-1.1 1.8M12 16.8v.2"/>',
    'moon' => '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/>',
    'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"/>',
    'logout' => '<path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4M15 8l4 4-4 4M19 12H9.5"/>',
    'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    'warning' => '<path d="M12 4L2.8 20h18.4zM12 10v4.5M12 17.3v.2"/>',
    'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
])
<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">{!! $paths[$name] !!}</svg>
