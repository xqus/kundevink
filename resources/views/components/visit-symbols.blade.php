@props(['row'])
{{-- Where a visit came from and what it used, as three pictures with names. --}}
<span class="symbols">@foreach (App\Support\Symbol::visit($row) as $symbol)<img @class(['symbol', 'flag' => $symbol['flag']]) src="{{ $symbol['url'] }}" alt="{{ $symbol['name'] }}" title="{{ $symbol['name'] }}" width="20" height="20" loading="lazy">@endforeach</span>
