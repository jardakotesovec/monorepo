@props(['text', 'required' => false])

<span class="label">
    {{ $text }}
    @if ($required)
        <span class="required" aria-hidden="true">*</span>
        <span class="pkp_screen_reader">{{ __('common.required') }}</span>
    @endif
</span>
