@php($count = count($journals) > 4 ? 'many' : count($journals))
<x-homepage-block name="contexts">
    <div class="homepage-block-contexts-header">
        <h2 class="homepage-block-contexts-title">{{ __('search.allJournals') }}</h2>
        <div class="homepage-block-contexts-desc">
            @if ($journals->isEmpty())
                <p>{{ __('site.noJournals') }}</p>
            @else
                <x-html :value="__('plugins.themes.eidos.option.homepageBlocks.contexts.desc', ['url' => e(url('index/search'))])" />
            @endif
        </div>
    </div>
    <ul class="homepage-block-contexts-list homepage-block-contexts-list-{{ $count }}">
        @foreach ($journals as $journal)
            <li class="homepage-block-contexts-item">
                <article class="homepage-block-contexts-item-wrapper">
                    @if ($thumbnails[$journal->id])
                        <img class="homepage-block-contexts-item-thumbnail" src="{{ $thumbnails[$journal->id]['url'] }}" alt="{{ $thumbnails[$journal->id]['altText'] }}" loading="lazy">
                    @endif
                    <h3 class="homepage-block-contexts-item-title"><a href="{{ url($journal->path) }}"><x-text :value="$journal->name" /></a></h3>
                    @if (! $journal->description->isEmpty())
                        <div class="homepage-block-contexts-item-desc"><x-html :value="$journal->description" /></div>
                    @endif
                    <div class="homepage-block-contexts-item-actions">
                        <x-arrow-link :href="url($journal->path)" truncate tabindex="-1" aria-hidden="true">{{ __('common.view') }}</x-arrow-link>
                        @if (in_array($journal->id, $withIssue, true))
                            <x-arrow-link :href="url($journal->path.'/issue/current')" truncate :aria-label="__('journal.currentIssue').': '.$journal->name">{{ __('journal.currentIssue') }}</x-arrow-link>
                        @endif
                    </div>
                </article>
            </li>
        @endforeach
    </ul>
</x-homepage-block>
