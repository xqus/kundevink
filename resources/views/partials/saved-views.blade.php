{{-- The saved views of the site. New ones are made from the filter bar. Expects $savedViews and $shownView. --}}
@php($manages = auth()->user()->manages($site))
<details class="menu saved-views">
    <summary class="btn plain"><x-icon name="bookmark" />Lagrede visninger</summary>
    <div class="drop">
        @forelse ($savedViews as $view)
            <div class="saved-view" data-saved-view>
                <div @class(['saved-view-row', 'shown' => $view->is($shownView)])>
                    <a href="{{ route('dashboard', ['site' => $site] + $view->address()) }}" @if ($view->is($shownView)) aria-current="true" @endif>
                        <span><strong>{{ $view->name }}</strong><span class="small muted">{{ $view->description($site) }}</span></span>
                        @if ($view->is($shownView))<x-icon name="check" />@endif
                    </a>
                    @if ($manages)
                        <button type="button" class="quiet" data-rename title="Endre navn" aria-label="Endre navn på {{ $view->name }}"><x-icon name="pencil" /></button>
                        <form method="post" action="{{ route('views.destroy', [$site, $view]) }}">@csrf @method('delete')<button class="quiet" title="Slett" aria-label="Slett {{ $view->name }}"><x-icon name="trash" /></button></form>
                    @endif
                </div>
                @if ($manages)
                    <form class="saved-view-name" method="post" action="{{ route('views.update', [$site, $view]) }}" hidden>
                        @csrf @method('patch')
                        <div class="field"><label for="view-name-{{ $view->id }}">Navn</label><input id="view-name-{{ $view->id }}" name="name" value="{{ $view->name }}" maxlength="{{ App\Models\SavedView::MAX_NAME }}" autocomplete="off" required></div>
                        <div class="row"><button class="btn">Lagre navnet</button><button type="button" class="btn plain" data-cancel>Avbryt</button></div>
                    </form>
                @endif
            </div>
        @empty
            <div class="saved-views-empty">
                <strong>Ingen lagrede visninger ennå</strong>
                @if ($manages)
                    <p class="small muted">Sett ett eller flere filtre, og trykk på bokmerket <x-icon name="bookmark" /> til høyre i søkeboksen. Da finner du utvalget igjen her.</p>
                    <button type="button" class="btn outline" data-start-filter>Sett et filter</button>
                @else
                    <p class="small muted">De som styrer nettstedet, kan lagre utvalg som dukker opp her.</p>
                @endif
            </div>
        @endforelse
    </div>
</details>
