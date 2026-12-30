{{-- The ways to find a preprint: a search and the main categories. --}}
@use('Pkp\Core\Enums\PublishingMode')
@inject('categories', 'Pkp\Core\Queries\CategoryList')
@props([
    /** @var Pkp\Core\Models\Context */
    'context',
])

<section class="archiveHeader">
    <section class="archiveHeader_search">
        @if ($context->publishing_mode !== PublishingMode::None)
            <form class="pkp_search" action="{{ url("$context->path/search") }}" method="get" role="search" aria-label="{{ __('submission.search') }}">
                <label for="query">{{ __('common.searchQuery') }}</label>
                <input type="text" id="query" name="query">
                <button type="submit" class="cmp_button">{{ __('common.search') }}</button>
            </form>
        @endif
    </section>
    <section class="archiveHeader_categories">
        <ul class="categories_listing">
            @foreach ($categories->main($context) as $category)
                <li class="category_{{ $category->path }}"><a href="{{ $category->url() }}"><x-text :value="$category->title" /></a></li>
            @endforeach
        </ul>
    </section>
</section>
