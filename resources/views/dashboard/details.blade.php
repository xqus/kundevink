@php($shared ??= false)
<x-app :title="App\Stats\Dimension::LABELS[$dimension][1]" :site="$site" :shared="$shared">
    <div class="head"><div><p style="margin: 0 0 6px"><a href="{{ $backUrl }}">Tilbake til dashbordet</a></p><h1>{{ App\Stats\Dimension::LABELS[$dimension][1] }}</h1></div>
        <div class="controls">@include('partials.period')</div></div>
    @include('partials.filters')
    <section class="card">@include('partials.bars')</section>
</x-app>
