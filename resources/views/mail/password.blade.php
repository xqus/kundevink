{{-- Laravel's own layout always shows the product name. With white label, people should only see the name of the account. --}}
<x-mail::layout :title="$sender">
<x-slot:header>
<x-mail::header :url="config('app.url')">
{{ $sender }}
</x-mail::header>
</x-slot:header>

# {{ $greeting }}

@foreach ($introLines as $line)
{{ $line }}

@endforeach
<x-mail::button :url="$actionUrl">
{{ $actionText }}
</x-mail::button>

@foreach ($outroLines as $line)
{{ $line }}

@endforeach
{{ $salutation }}

<x-slot:subcopy>
<x-mail::subcopy>
Virker ikke knappen? Kopier denne adressen inn i nettleseren: <span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-mail::subcopy>
</x-slot:subcopy>

<x-slot:footer>
<x-mail::footer>
{{ $sender }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
