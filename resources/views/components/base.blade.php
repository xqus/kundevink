{{-- `canonical` marks a public page search engines may list: it adds the address and what a shared link shows. --}}
@props(['title', 'description' => null, 'canonical' => null, 'type' => 'website', 'image' => '/images/share-home.png', 'index' => true])
<!doctype html>
<html lang="nb" data-theme="{{ auth()->user()?->theme === 'dark' && ! ($shared ?? false) && ! request()->routeIs('landing', 'waiting-list', 'help', 'help.*', 'privacy', 'terms', 'dpa', 'public') ? 'dark' : 'light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @if ($description)<meta name="description" content="{{ $description }}">@endif
    @unless ($index)<meta name="robots" content="noindex, follow">@endunless
    @if ($canonical)
        <link rel="canonical" href="{{ $canonical }}">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:type" content="{{ $type }}">
        <meta property="og:locale" content="nb_NO">
        <meta property="og:url" content="{{ $canonical }}">
        <meta property="og:title" content="{{ $title }}">
        @if ($description)<meta property="og:description" content="{{ $description }}">@endif
        <meta property="og:image" content="{{ canonical($image) }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body>{{ $slot }}</body>
</html>
