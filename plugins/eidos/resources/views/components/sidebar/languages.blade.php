<x-sidebar.block class="block_language" :title="__('common.language')">
    <ul>
        @foreach ($languages as $language)
            <li @class(["locale_$language->code", 'current' => $language->isCurrent])>
                <a
                    href="{{ $language->url }}"
                    lang="{{ $language->tag }}"
                    hreflang="{{ $language->tag }}"
                    @if ($language->isCurrent) aria-current="true" @endif
                >{{ $language->name }}</a>
            </li>
        @endforeach
    </ul>
</x-sidebar.block>
