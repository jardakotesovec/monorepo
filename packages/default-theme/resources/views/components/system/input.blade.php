{{-- An input with its label and error. What was entered comes back after an error, but no password. --}}
@use('Illuminate\Support\Str')
@use('Pkp\Core\Support\FormField')
@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => true,
    /** Help, below the field. It may have simple markup */
    'hint' => null,
    /** Of the element around it, if its name does not say it */
    'boxClass' => null,
    /** False if the form shows its errors itself */
    'showsError' => true,
])

@php
    $field = new FormField($name);
    [$key, $id] = [$field->key, $field->id];
    $describedBy = array_filter([$showsError && $errors->has($key) ? "$id-error" : null, $hint ? "$id-hint" : null]);
@endphp
<div class="{{ $boxClass ?? Str::snake(Str::camel($id)) }}">
    <label>
        <x-system.label :text="$label" :$required />
        <input
            {{ $attributes }}
            type="{{ $type }}"
            id="{{ $id }}"
            name="{{ $name }}"
            @if ($type !== 'password') value="{{ $field->entered($value) }}" @endif
            @required($required)
            @error($key) aria-invalid="true" @enderror
            @if ($describedBy) aria-describedby="{{ implode(' ', $describedBy) }}" @endif
        >
    </label>
    @if ($showsError && $errors->has($key))
        <span class="pkp_screen_reader" id="{{ $id }}-error">{{ $errors->first($key) }}</span>
    @endif
    @if ($hint)
        <p class="description" id="{{ $id }}-hint"><x-html :value="$hint" /></p>
    @endif
    {{ $slot }}
</div>
