{{-- A field for several lines, like <x-system.input>. --}}
@use('Pkp\Core\Support\FormField')
@props([
    'name',
    'label',
    'value' => null,
    'required' => true,
    'rows' => 3,
    /** Help, below the field. It may have simple markup */
    'hint' => null,
])

@php
    $field = new FormField($name);
    [$key, $id] = [$field->key, $field->id];
    // Of the field, or of one of its lines.
    $error = $errors->first($key) ?: $errors->first("$key.*");
    $describedBy = array_filter([$error ? "$id-error" : null, $hint ? "$id-hint" : null]);
@endphp
<div class="system-form-field">
    <x-system.field-label :for="$id" :$label :$required />
    <textarea
        {{ $attributes->class('system-form-input') }}
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @required($required)
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ implode(' ', $describedBy) }}" @endif
    >{{ $field->entered($value) }}</textarea>
    @if ($hint)
        <p id="{{ $id }}-hint"><x-html :value="$hint" /></p>
    @endif
    @if ($error)
        <p class="system-form-field-error" id="{{ $id }}-error">{{ $error }}</p>
    @endif
</div>
