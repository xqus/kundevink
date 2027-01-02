{{-- What is on this page, to the right of an article. --}}
@props(['toc'])
@if (count($toc) > 1)
    <aside class="help-toc" aria-labelledby="toc-title">
        <h2 id="toc-title">På denne siden</h2>
        <ul data-help-toc>
            @foreach ($toc as $heading)
                <li @if ($heading['level'] === 3) class="sub" @endif><a href="#{{ $heading['id'] }}">{{ $heading['text'] }}</a></li>
            @endforeach
        </ul>
    </aside>
@else
    <div class="help-toc"></div>
@endif
