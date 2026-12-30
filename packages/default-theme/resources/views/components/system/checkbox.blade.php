{{-- The label is in the slot, because it can have a link: <x-system.checkbox name="…"><x-html :value="…" /></x-system.checkbox> --}}
@props([
    'name',
    'value' => '1',
    'checked' => null,
])

@php($field = new Pkp\Core\Support\FormField($name))
@php($key = $field->key)
{{-- Several with the same name share one message, which is up to the form. --}}
@php($isSingle = ! str_ends_with($name, '[]'))
<label>
    <input
        {{ $attributes }}
        type="checkbox"
        @if ($isSingle) id="{{ $field->id }}" @endif
        name="{{ $name }}"
        value="{{ $value }}"
        @checked($checked ?? (bool) old($key))
        @error($key) aria-invalid="true" @if ($isSingle) aria-describedby="{{ $field->id }}-error" @endif @enderror
    >
    {{ $slot }}
</label>
@if ($isSingle)
    @error($key)
        <div class="pkp_screen_reader" id="{{ $field->id }}-error">{{ $message }}</div>
    @enderror
@endif
