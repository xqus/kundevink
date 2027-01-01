{{-- Opens the whole list. app.js shows it in a dialog, and also brings out the icon when a name does not fit. --}}
<a class="btn plain expand" href="{{ $url }}" data-full-list title="Vis hele listen" aria-label="Vis hele listen: {{ $title }}" @unless ($more) hidden @endunless><x-icon name="expand" /></a>
