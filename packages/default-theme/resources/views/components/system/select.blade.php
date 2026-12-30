@use('Illuminate\Support\Str')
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
<div class="{{ Str::snake(Str::camel($id)) }}">
    <label>
        <x-system.label :text="$label" :$required />
        <select
            {{ $attributes }}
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
    </label>
    @error($key)
        <span class="pkp_screen_reader" id="{{ $id }}-error">{{ $message }}</span>
    @enderror
</div>
