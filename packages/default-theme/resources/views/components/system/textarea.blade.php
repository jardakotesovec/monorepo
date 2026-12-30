{{-- A field for several lines, like <x-system.input>. --}}
@use('Illuminate\Support\Str')
@use('Pkp\Core\Support\FormField')
@props([
    'name',
    'label',
    'value' => null,
    'required' => true,
    /** Help, below the field. It may have simple markup */
    'hint' => null,
    /** Of the element around it, if its name does not say it */
    'boxClass' => null,
])

@php
    $field = new FormField($name);
    [$key, $id] = [$field->key, $field->id];
    // Of the field, or of one of its lines.
    $error = $errors->first($key) ?: $errors->first("$key.*");
    $describedBy = array_filter([$error ? "$id-error" : null, $hint ? "$id-hint" : null]);
@endphp
<div class="{{ $boxClass ?? Str::snake(Str::camel($id)) }}">
    <label>
        <x-system.label :text="$label" :$required />
        <textarea
            {{ $attributes }}
            id="{{ $id }}"
            name="{{ $name }}"
            @required($required)
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ implode(' ', $describedBy) }}" @endif
        >{{ $field->entered($value) }}</textarea>
    </label>
    @if ($error)
        <span class="pkp_screen_reader" id="{{ $id }}-error">{{ $error }}</span>
    @endif
    @if ($hint)
        <p class="description" id="{{ $id }}-hint"><x-html :value="$hint" /></p>
    @endif
</div>
