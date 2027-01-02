@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])
@php($id = $attributes->get('id', $name))
{{-- Pages without a session have no errors unless the controller shares them. --}}
@php($errors ??= new Illuminate\Support\ViewErrorBag)
<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    <input {{ $attributes->merge(['id' => $id]) }} type="{{ $type }}" name="{{ $name }}"
        @if (! in_array($type, ['password', 'file'])) value="{{ old($name, $value) }}" @endif
        @if ($hint || $errors->has($name)) aria-describedby="{{ $id }}-info" @endif
        @error($name) aria-invalid="true" @enderror>
    @error($name)
        <span class="error" id="{{ $id }}-info">{{ $message }}</span>
    @else
        @if ($hint)<span class="hint" id="{{ $id }}-info">{{ $hint }}</span>@endif
    @enderror
</div>
