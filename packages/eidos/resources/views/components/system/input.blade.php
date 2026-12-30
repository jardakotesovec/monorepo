{{-- An input with its label and error. What was entered comes back after an error, but no password. --}}
@use('Pkp\Core\Support\FormField')
@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => true,
    /** Help, below the field. It may have simple markup */
    'hint' => null,
])

@php
    $field = new FormField($name);
    [$key, $id] = [$field->key, $field->id];
    $describedBy = array_filter([$errors->has($key) ? "$id-error" : null, $hint ? "$id-hint" : null]);
@endphp
<div class="system-form-field">
    <x-system.field-label :for="$id" :$label :$required />
    <input
        {{ $attributes->class('system-form-input') }}
        type="{{ $type }}"
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($type !== 'password') value="{{ $field->entered($value) }}" @endif
        @required($required)
        @error($key) aria-invalid="true" @enderror
        @if ($describedBy) aria-describedby="{{ implode(' ', $describedBy) }}" @endif
    >
    @if ($hint)
        <p id="{{ $id }}-hint"><x-html :value="$hint" /></p>
    @endif
    @error($key)
        <p class="system-form-field-error" id="{{ $id }}-error">{{ $message }}</p>
    @enderror
    {{ $slot }}
</div>
