@php($description = $theme->text('browse_by_category_description', ['url' => e($browseUrl)]))
<x-homepage-block name="categories" class="homepage-block-categories-as-{{ $withDescription ? 'block' : 'list' }}">
    <div class="homepage-block-categories-header">
        <h2 class="homepage-block-categories-title">{{ $theme->text('browse_by_category_title') }}</h2>
        @if ($description !== '')
            <div class="homepage-block-categories-desc"><x-html :value="$description" /></div>
        @endif
    </div>
    <ul class="homepage-block-categories-list">
        @foreach ($categories as $category)
            <li class="homepage-block-categories-list-item">
                <h3>
                    <a class="homepage-block-categories-category-title" href="{{ $category->url() }}"><x-text :value="$category->title" /></a>
                </h3>
                @if ($withDescription)
                    @if (! $category->description->isEmpty())
                        <div class="homepage-block-categories-category-desc"><x-html :value="$category->description" /></div>
                    @endif
                    <div class="homepage-block-categories-category-actions" aria-hidden="true">
                        <x-arrow-link :href="$category->url()" truncate tabindex="-1">{{ __('submissions.browseByCategory.viewCategory') }}</x-arrow-link>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</x-homepage-block>
