<x-sidebar.block class="block_custom" id="customblock-{{ $block->key }}" :title="$block->title->best()" :shows-title="$block->showTitle">
    <div class="html-text"><x-html :value="$block->content" trusted /></div>
</x-sidebar.block>
