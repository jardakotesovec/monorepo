<x-layout :$head>
    @if ($frame->context())
        <x-context-home :context="$frame->context()" :image="$frame->homepageImage" />
    @else
        <div class="page_index_site">
            <x-home-block name="highlights" :of="$frame->owner" />
            @if (! $frame->description->isEmpty())
                <div class="about_site"><x-html :value="$frame->description" trusted /></div>
            @endif
            <x-home-block name="announcement" :of="$frame->owner" />
            <x-home-block name="contexts" :of="$frame->owner" />
        </div>
    @endif
</x-layout>
