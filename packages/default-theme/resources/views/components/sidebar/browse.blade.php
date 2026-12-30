<div class="pkp_block block_browse">
    <h2 class="title">{{ __('plugins.block.browse') }}</h2>
    <nav class="content" aria-label="{{ __('plugins.block.browse') }}">
        <ul>
            <li class="has_submenu">
                <span class="category_header">{{ __('plugins.block.browse.category') }}</span>
                <x-sidebar.categories :$categories :$current parent="0" class="categories_list" />
            </li>
        </ul>
    </nav>
</div>
