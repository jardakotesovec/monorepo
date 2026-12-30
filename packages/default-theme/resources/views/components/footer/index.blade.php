<div class="pkp_structure_footer_wrapper" role="contentinfo">
    <a id="pkp_content_footer"></a>
    <div class="pkp_structure_footer">
        @if (! $frame->owner->page_footer->isEmpty())
            <div class="pkp_footer_content"><x-html :value="$frame->owner->page_footer" trusted /></div>
        @endif
        <div class="pkp_brand_footer">
            <a href="{{ $frame->url('about/aboutThisPublishingSystem') }}">
                <img alt="{{ __('about.aboutThisPublishingSystem') }}" src="{{ Vite::asset('packages/default-theme/resources/images/'.config('pkp.app').'_brand.png', 'build-site') }}">
            </a>
        </div>
    </div>
</div>
