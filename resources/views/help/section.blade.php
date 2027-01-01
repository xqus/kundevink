<x-help :title="$section['title'].' · Hjelp'" :description="$section['summary']" :sections="$sections" :current="$slug">
    <main id="content" class="help-article" tabindex="-1">
        <nav class="help-crumbs" aria-label="Du er her"><a href="{{ route('help') }}">Hjelp</a><span aria-hidden="true">/</span><span>{{ $section['title'] }}</span></nav>
        <h1>{{ $section['title'] }}</h1>
        <p class="help-lead">{{ $section['summary'] }}</p>
        <ul class="help-hits">
            @foreach ($section['articles'] as $article)
                <li><a href="{{ route('help.article', [$slug, $article['slug']]) }}"><strong>{{ $article['title'] }}</strong><span>{{ $article['summary'] }}</span></a></li>
            @endforeach
        </ul>
    </main>
    <div class="help-toc"></div>
</x-help>
