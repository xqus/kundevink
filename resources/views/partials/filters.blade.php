{{-- The bar with the active filters, where more can be added, and notes about what the numbers cover. --}}
@php
    use App\Stats\Dimension;
    use App\Stats\Filter;

    $active = array_map(Filter::from(...), array_keys($filters), $filters);
    $without = fn (Filter $filter) => array_diff_key($filters, [$filter->dimension => 1]);
    $periodQuery = Illuminate\Support\Arr::only(App\Http\Controllers\DashboardController::viewQuery(request()), ['period', 'from', 'to']);
    // The goals themselves are leads and events, so that page cannot be filtered on them.
    $kinds = array_diff_key(Dimension::LABELS, request()->routeIs('goals') ? ['lead' => 1, 'event' => 1] : []);
    $dimensions = array_map(fn (string $key) => ['key' => $key, 'label' => Filter::dimensionLabel($key), 'part' => $key !== 'meta' && ! Filter::hasFixedValues($key)], array_keys($kinds));
    $canSave = isset($savedViews) && $active && ! ($shared ?? false) && auth()->user()->manages($site);
@endphp
<div class="filter-bar" id="filter-bar" data-filter-bar @if (! $active) hidden @endif
    data-values="{{ ($shared ?? false) ? route('shared.filter-values', ['token' => request()->route('token')] + $periodQuery) : route('filter-values', ['site' => $site] + $periodQuery) }}"
    data-dimensions="{{ json_encode($dimensions) }}" role="group" aria-label="Filtre">
    <x-icon name="search" />
    <div class="filter-list">
        @foreach ($active as $filter)
            <div class="filter">
                <details class="menu">
                    <summary title="{{ $filter->summary() }}"><span>{{ $filter->label() }}</span> <em>{{ $filter->operatorText() }}</em> <strong>{{ $filter->text() }}</strong></summary>
                    <div class="drop" data-filter="{{ $filter->dimension }}" data-operator="{{ $filter->operator }}" data-value="{{ $filter->value }}" data-text="{{ $filter->text() }}">
                        @foreach ($filter->operators() as $operator => $words)
                            <a href="{{ view_url(['filter' => array_replace($filters, [$filter->dimension => $filter->given($operator)])]) }}" data-set-operator="{{ $operator }}" @if ($operator === $filter->operator) aria-current="true" @endif>{{ $filter->label() }} {{ $words }} @if ($operator === $filter->operator)<x-icon name="check" />@endif</a>
                        @endforeach
                        @if ($filter->takesPart())
                            <hr>
                            <form class="filter-value">
                                <div class="field"><label for="filter-value-{{ $filter->dimension }}">Verdi</label>
                                    <input id="filter-value-{{ $filter->dimension }}" value="{{ $filter->text() }}" maxlength="200" list="filter-values-{{ $filter->dimension }}" autocomplete="off" spellcheck="false" required></div>
                                <datalist id="filter-values-{{ $filter->dimension }}"></datalist>
                                <button class="btn">Bruk</button>
                            </form>
                        @endif
                    </div>
                </details>
                <a class="filter-remove" href="{{ view_url(['filter' => $without($filter)]) }}" aria-label="Fjern filteret {{ $filter->summary() }}"><x-icon name="close" /></a>
            </div>
        @endforeach
        <div class="filter-add">
            <span class="filter-draft" data-draft hidden></span>
            <input data-filter-input role="combobox" aria-expanded="false" aria-controls="filter-options" aria-autocomplete="list" aria-label="Legg til et filter" placeholder="{{ $active ? 'Legg til filter' : 'Søk etter side, henviser, by og mer' }}" maxlength="200" autocomplete="off" autocapitalize="off" spellcheck="false">
        </div>
    </div>
    @if ($active)
        <div class="filter-tools">
            @if ($canSave)
                <details class="menu" data-save-view>
                    <summary @class(['saved' => $shownView]) title="{{ $shownView ? "Lagret som «{$shownView->name}»" : 'Lagre som visning' }}" aria-label="Lagre som visning{{ $shownView ? " (lagret som «{$shownView->name}»)" : '' }}"><x-icon name="bookmark" /></summary>
                    <div class="drop">
                        <form class="stack" method="post" action="{{ route('views.store', $site) }}">
                            @csrf
                            <input type="hidden" name="query" value="{{ http_build_query(App\Http\Controllers\DashboardController::viewQuery(request())) }}">
                            <x-field name="name" id="filter-view-name" label="Lagre som visning" :value="App\Models\SavedView::suggestedName($filters)" :maxlength="App\Models\SavedView::MAX_NAME" autocomplete="off" required hint="Perioden og filtrene blir med." />
                            <button class="btn">Lagre</button>
                        </form>
                    </div>
                </details>
            @endif
            <a href="{{ view_url(['filter' => null]) }}" title="Fjern alle filtre" aria-label="Fjern alle filtre"><x-icon name="close" /></a>
        </div>
    @endif
    <div class="drop" id="filter-options" role="listbox" aria-label="Forslag" hidden></div>
</div>
@unless ($covered)
    <p class="notice warn">Enkeltbesøk slettes etter {{ config('product.retention_days') }} dager. Her ser du derfor bare tall fra {{ $site->rawSince()->locale('nb')->isoFormat('D. MMMM') }} og fram til i dag.</p>
@endunless
