@php($section = $sections[$article['section']])
<x-help :title="$article['title']" :description="$article['summary']" :sections="$sections" :current="$article['section'].'/'.$article['slug']">
    <main id="innhold" class="help-article" tabindex="-1">
        <nav class="help-crumbs" aria-label="Du er her"><a href="{{ route('help') }}">Hjelp</a><span aria-hidden="true">/</span><span>{{ $section['title'] }}</span></nav>
        <h1>{{ $article['title'] }}</h1>
        <p class="help-lead">{{ $article['summary'] }}</p>
        <div class="help-prose">{!! $article['html'] !!}</div>

        <nav class="help-next" aria-label="Forrige og neste artikkel">
            @if ($previous)<a href="{{ route('help.article', [$previous['section'], $previous['slug']]) }}" rel="prev"><span class="small muted">Forrige</span><strong>{{ $previous['title'] }}</strong></a>@else<span></span>@endif
            @if ($next)<a class="forward" href="{{ route('help.article', [$next['section'], $next['slug']]) }}" rel="next"><span class="small muted">Neste</span><strong>{{ $next['title'] }}</strong></a>@endif
        </nav>
    </main>

    @if (count($article['toc']) > 1)
        <aside class="help-toc" aria-labelledby="toc-tittel">
            <h2 id="toc-tittel">På denne siden</h2>
            <ul data-help-toc>
                @foreach ($article['toc'] as $heading)
                    <li @if ($heading['level'] === 3) class="sub" @endif><a href="#{{ $heading['id'] }}">{{ $heading['text'] }}</a></li>
                @endforeach
            </ul>
        </aside>
    @else
        <div class="help-toc"></div>
    @endif
</x-help>
