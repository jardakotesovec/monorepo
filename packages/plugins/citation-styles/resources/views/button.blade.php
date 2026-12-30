{{-- Leads to a page with the citation. The script opens it in the window below instead. --}}
<a class="article-sidebar-cite-button" href="{{ $url }}" rel="nofollow" data-opens-citation>
    <x-icons.cite />
    <span class="article-sidebar-cite-button-text">{{ __('submission.howToCite.cite') }}</span>
</a>
<x-dialog id="citation" class="citation-dialog" :title="__('submission.howToCite')">
    <div aria-live="polite" data-citation-place></div>
</x-dialog>
