<x-help :title="$document['search']" type="article" image="/images/share-home.png" :description="$document['summary']" :sections="$sections" :current="$slug">
    <main id="content" class="help-article" tabindex="-1">
        <nav class="help-crumbs" aria-label="Du er her"><a href="{{ route('help') }}">Hjelp</a><span aria-hidden="true">/</span><span>Vilkår og personvern</span></nav>
        <h1>{{ $document['heading'] }}</h1>
        <div class="help-prose">{!! $document['html'] !!}</div>
    </main>
    <x-help-toc :toc="$document['toc']" />
</x-help>
