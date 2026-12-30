@props(['for', 'label', 'required' => false])

<label for="{{ $for }}" class="system-form-label">
    {{ $label }}
    @if ($required)
        <span class="required" aria-hidden="true">*</span>
        <span class="sr-only">{{ __('common.required') }}</span>
    @endif
</label>
