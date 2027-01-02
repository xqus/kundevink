{{-- What came of the last action, in the corner. Warnings stay until they are closed. Without JavaScript they stand at the top of the page. --}}
@if (session('status') || session('warning'))
    <div class="toasts">
        @foreach (['status' => 'check', 'warning' => 'warning'] as $type => $icon)
            @continue(! session($type))
            <div class="toast" data-toast="{{ $type }}">
                <x-icon :name="$icon" />
                <p role="{{ $type === 'warning' ? 'alert' : 'status' }}">{{ session($type) }}</p>
                <button type="button" class="toast-close" aria-label="Lukk meldingen" title="Lukk"><x-icon name="close" /></button>
            </div>
        @endforeach
    </div>
@endif
