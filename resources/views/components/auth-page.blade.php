@props(['title'])
<x-base :title="$title.' · '.config('app.name')">
    <main class="auth">
        <x-logo />
        <div class="card">
            <h1 style="font-size: 26px">{{ $title }}</h1>
            @if (session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
            {{ $slot }}
        </div>
    </main>
</x-base>
