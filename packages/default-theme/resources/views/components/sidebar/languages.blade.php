{{-- As in version 3 in the order of the codes, and with the country only if the language is there twice. --}}
@use('Pkp\Core\Localization\Languages')
@php
    $languages = collect($languages)->sortBy('code');
    $times = $languages->countBy(fn ($language) => strtok($language->code, '_@'));
    $name = function ($language) use ($times) {
        $short = strtok($language->code, '_@');

        $code = $times[$short] > 1 ? $language->code : $short;

        return Languages::nameInText($code, $code);
    };
@endphp
<x-sidebar.block class="block_language" :title="__('common.language')">
    <ul>
        @foreach ($languages as $language)
            <li @class(["locale_$language->code", 'current' => $language->isCurrent]) lang="{{ $language->tag }}">
                <a href="{{ $language->url }}" hreflang="{{ $language->tag }}" @if ($language->isCurrent) aria-current="true" @endif>{{ $name($language) }}</a>
            </li>
        @endforeach
    </ul>
</x-sidebar.block>
