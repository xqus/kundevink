{{-- Filled in by app.js when the tracking script runs, so that App\Tracking\OwnSite may count the form when it succeeds. --}}
@if (config('product.own_site'))<input type="hidden" name="counted" data-counted>@endif
