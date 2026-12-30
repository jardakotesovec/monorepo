<x-sidebar.block class="block_custom" id="customblock-{{ $block->key }}" :title="$block->title->best()" :shows-title="$block->showTitle">
    <x-html :value="$block->content" trusted />
</x-sidebar.block>
