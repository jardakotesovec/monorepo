@use('Pkp\Core\Support\FormField')
@props([
    'name',
    'label',
    /** Texts by value */
    'options',
    'value' => null,
    'required' => true,
])

@php
    $field = new FormField($name);
    [$key, $id] = [$field->key, $field->id];
    $entered = $field->entered($value);
@endphp
<div class="system-form-field">
    <x-system.field-label :for="$id" :$label :$required />
    <select
        {{ $attributes->class('system-form-select') }}
        id="{{ $id }}"
        name="{{ $name }}"
        @required($required)
        @error($key) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
    >
        <option value=""></option>
        @foreach ($options as $option => $text)
            <option value="{{ $option }}" @selected($entered === (string) $option)>{{ $text }}</option>
        @endforeach
    </select>
    @error($key)
        <p class="system-form-field-error" id="{{ $id }}-error">{{ $message }}</p>
    @enderror
</div>
