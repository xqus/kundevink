{{-- Counts visits to our own public pages. Never on pages behind the login, shared links or customers' public statistics. --}}
@if (config('product.own_site'))<script defer src="{{ asset('k.js') }}" data-site="{{ config('product.own_site') }}"></script>@endif
