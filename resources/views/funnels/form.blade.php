{{-- A new funnel, or a change to one. Every step is here from the start, and funnel-form.js hides the empty ones. --}}
<x-app :title="$funnel ? 'Endre trakten' : 'Ny trakt'" :site="$site">
    <div class="head"><div>
        <x-back href="{{ $funnel ? route('funnels.show', [$site, $funnel]) : route('funnels', $site) }}">{{ $funnel ? $funnel->name : 'Alle trakter' }}</x-back>
        <h1>{{ $funnel ? 'Endre trakten' : 'Ny trakt' }}</h1>
        <p>Velg stegene i den rekkefølgen du vil at de besøkende skal ta dem. To steg er nok, og åtte er det meste.</p>
    </div></div>
    <section class="card narrow">
        <form class="stack" method="post" action="{{ $funnel ? route('funnels.update', [$site, $funnel]) : route('funnels.store', $site) }}" data-funnel-form>
            @csrf
            @if ($funnel)@method('patch')@endif
            <x-field name="name" label="Navn på trakten" :value="$funnel?->name" placeholder="Fra forsiden til bestilling" maxlength="100" autocomplete="off" />
            @error('steps')<p class="error" role="alert">{{ $message }}</p>@enderror
            <div class="stack" data-steps>
                @foreach ($steps as $i => $step)
                    @php($type = ($step['type'] ?? 'page') === 'action' ? 'action' : 'page')
                    <fieldset class="funnel-row" data-step>
                        <legend>Steg <span data-number>{{ $i + 1 }}</span></legend>
                        <div class="field">
                            <label for="step-{{ $i }}-type">Hva skjer?</label>
                            <select id="step-{{ $i }}-type" name="steps[{{ $i }}][type]">
                                <option value="page" @selected($type === 'page')>Åpner en side</option>
                                <option value="action" @selected($type === 'action')>Gjør en handling</option>
                            </select>
                        </div>
                        <div class="field for-page">
                            <label for="step-{{ $i }}-page">Adressen til siden</label>
                            <input id="step-{{ $i }}-page" name="steps[{{ $i }}][page]" value="{{ $step['page'] ?? '' }}" placeholder="/priser" list="known-pages" maxlength="500" autocomplete="off" spellcheck="false" @error("steps.$i.page") aria-invalid="true" aria-describedby="step-{{ $i }}-error" @enderror>
                            @error("steps.$i.page")<span class="error" id="step-{{ $i }}-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="field for-action">
                            <label for="step-{{ $i }}-action">Handling eller mål</label>
                            <select id="step-{{ $i }}-action" name="steps[{{ $i }}][action]" @error("steps.$i.action") aria-invalid="true" aria-describedby="step-{{ $i }}-error" @enderror>
                                <option value="">Velg</option>
                                @if ($goals->isNotEmpty())
                                    <optgroup label="Mål">
                                        @foreach ($goals as $goal)<option value="goal:{{ $goal->id }}" @selected(($step['action'] ?? '') === "goal:{$goal->id}")>{{ $goal->name }}</option>@endforeach
                                    </optgroup>
                                @endif
                                <optgroup label="Handlinger">
                                    @foreach ($events as $name => $label)<option value="event:{{ $name }}" @selected(($step['action'] ?? '') === "event:{$name}")>{{ $label }}</option>@endforeach
                                </optgroup>
                            </select>
                            @error("steps.$i.action")<span class="error" id="step-{{ $i }}-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="funnel-tools" data-tools hidden>
                            <button type="button" class="btn plain" data-up aria-label="Flytt steget opp"><x-icon name="up" /></button>
                            <button type="button" class="btn plain" data-remove aria-label="Fjern steget"><x-icon name="close" /></button>
                        </div>
                    </fieldset>
                @endforeach
            </div>
            <div class="controls" data-add hidden><button type="button" class="btn outline">Legg til et steg</button></div>
            <p class="small muted">Bruk * for flere sider: /tjenester/* gjelder alle sidene under /tjenester. Mangler handlingen i lista? <a href="{{ route('help.article', ['events', 'mark-your-own']) }}">Slik merker du en knapp eller et skjema</a></p>
            <datalist id="known-pages">@foreach ($pages as $path)<option value="{{ $path }}"></option>@endforeach</datalist>
            <div class="controls"><button class="btn">{{ $funnel ? 'Lagre endringene' : 'Lagre trakten' }}</button></div>
            <p class="small muted">@if ($funnel)Endrer du stegene, teller vi de siste {{ config('product.retention_days') }} dagene på nytt. Eldre tall for trakten blir slettet, fordi de gjelder de gamle stegene.@else Vi teller også de siste {{ config('product.retention_days') }} dagene.@endif</p>
        </form>
    </section>
    @if ($funnel)
        <section class="card narrow">
            <h2>Slett trakten</h2>
            <p>Tallene for trakten forsvinner. Besøkene og kundevinkene blir stående.</p>
            <form method="post" action="{{ route('funnels.destroy', [$site, $funnel]) }}">@csrf @method('delete')<button class="btn danger">Slett «{{ $funnel->name }}»</button></form>
        </section>
    @endif
</x-app>
