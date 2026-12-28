<x-sidebar.block class="block_browse" :title="__('plugins.block.browse')">
    <nav aria-label="{{ __('plugins.block.browse.category') }}">
        <p class="category_header" aria-hidden="true">{{ __('plugins.block.browse.category') }}</p>
        <x-sidebar.categories :$categories :$current parent="0" />
    </nav>
</x-sidebar.block>
