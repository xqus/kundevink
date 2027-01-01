@props(['title', 'description' => null])
<!doctype html>
<html lang="nb" data-theme="{{ auth()->user()?->theme === 'dark' && ! ($shared ?? false) && ! request()->routeIs('landing', 'privacy') ? 'dark' : 'light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @if ($description)<meta name="description" content="{{ $description }}">@endif
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body>{{ $slot }}</body>
</html>
