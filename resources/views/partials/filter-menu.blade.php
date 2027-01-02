{{-- The button that sets a filter for the page it is on. --}}
<details class="menu">
    <summary class="btn plain"><x-icon name="search" />Filter</summary>
    <div class="drop">
        <form class="stack" method="get" onsubmit="this.v.name = 'filter[' + this.d.value + ']'; this.d.disabled = true">
            @include('partials.keep-query', ['except' => ['page']])
            <div class="field"><label for="filter-d">Vis bare besøk der</label>
                <select id="filter-d" name="d">
                    @foreach (App\Stats\Dimension::LABELS as $key => $labels)
                        @continue(in_array($key, ['country', 'language', 'lead', 'event', 'meta']))
                        <option value="{{ $key }}">{{ App\Stats\Dimension::label($key) }}</option>
                    @endforeach
                </select></div>
            <div class="field"><label for="filter-v">er nøyaktig</label><input id="filter-v" name="v" required placeholder="/priser"></div>
            <button class="btn">Bruk filteret</button>
            @isset ($hint)<p class="small muted">{{ $hint }}</p>@endisset
        </form>
    </div>
</details>
