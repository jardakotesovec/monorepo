@php($count = count($contexts) > 4 ? 'many' : count($contexts))
<x-homepage-block name="contexts">
    <div class="homepage-block-contexts-header">
        <h2 class="homepage-block-contexts-title">{{ __('search.allJournals') }}</h2>
        <div class="homepage-block-contexts-desc">
            @if ($contexts->isEmpty())
                <p>{{ __('site.noJournals') }}</p>
            @else
                <x-html :value="__('plugins.themes.eidos.option.homepageBlocks.contexts.desc', ['url' => e(url('index/search'))])" />
            @endif
        </div>
    </div>
    <ul class="homepage-block-contexts-list homepage-block-contexts-list-{{ $count }}">
        @foreach ($contexts as $context)
            <li class="homepage-block-contexts-item">
                <article class="homepage-block-contexts-item-wrapper">
                    @if ($thumbnails[$context->id])
                        <img class="homepage-block-contexts-item-thumbnail" src="{{ $thumbnails[$context->id]['url'] }}" alt="{{ $thumbnails[$context->id]['altText'] }}" loading="lazy">
                    @endif
                    <h3 class="homepage-block-contexts-item-title"><a href="{{ url($context->path) }}"><x-text :value="$context->name" /></a></h3>
                    @if (! $context->description->isEmpty())
                        <div class="homepage-block-contexts-item-desc"><x-html :value="$context->description" /></div>
                    @endif
                    <div class="homepage-block-contexts-item-actions">
                        <x-arrow-link :href="url($context->path)" truncate tabindex="-1" aria-hidden="true">{{ __('common.view') }}</x-arrow-link>
                        @if (in_array($context->id, $withIssue, true))
                            <x-arrow-link :href="url($context->path.'/issue/current')" truncate :aria-label="__('journal.currentIssue').': '.$context->name">{{ __('journal.currentIssue') }}</x-arrow-link>
                        @endif
                    </div>
                </article>
            </li>
        @endforeach
    </ul>
</x-homepage-block>
