@props(['article', 'galleys', 'jatsUrl', 'shareLinks', 'blocks'])
@php($publication = $article->publication)

<aside class="article-sidebar" aria-label="{{ __('article.details') }}">
    <div class="article-sidebar-top">
        <x-download :$galleys :of="$publication->fullTitle()">
            @if ($jatsUrl)
                <li>
                    <a class="galley-link" href="{{ $jatsUrl }}">
                        <x-icons.galley-other />
                        <span class="galley-link-name">{{ __('publication.jats.download') }}</span>
                    </a>
                </li>
            @endif
        </x-download>
        <x-slot-for name="article.actions" :$article />
        @if ($shareLinks !== [])
            <x-dropdown class="article-sidebar-share" trigger-class="article-sidebar-share-button">
                <x-slot:trigger>
                    <x-icons.share />
                    <span class="article-sidebar-share-button-text">{{ __('plugins.themes.eidos.share') }}</span>
                </x-slot>
                <x-share-links :links="$shareLinks" />
            </x-dropdown>
        @endif
    </div>

    @foreach ($blocks as $block)
        @include($block->view, [...$block->data, 'heading' => 'h2'])
    @endforeach
    <x-slot-for name="article.sidebar" :$article />
</aside>
