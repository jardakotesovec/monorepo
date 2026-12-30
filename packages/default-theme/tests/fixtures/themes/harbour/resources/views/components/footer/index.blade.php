<div class="pkp_structure_footer_wrapper harbour" role="contentinfo">
    <a id="pkp_content_footer"></a>
    <div class="pkp_structure_footer">
        <x-menu :items="$frame->menu('footer')" class="harbour_menu" />
        @if ($theme->text('opening_hours') !== '')
            <p class="harbour_hours">{{ $theme->text('opening_hours') }}</p>
        @endif
        @if (! $frame->owner->page_footer->isEmpty())
            <div class="pkp_footer_content"><x-html :value="$frame->owner->page_footer" trusted /></div>
        @endif
    </div>
</div>
