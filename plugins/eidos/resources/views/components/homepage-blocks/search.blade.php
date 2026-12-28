@php
    // Few articles are not worth counting.
    $description = $atLeast === null && str_contains($theme->text('search_block_description'), '{$count}')
        ? ''
        : $theme->text('search_block_description', ['count' => Illuminate\Support\Number::format($atLeast ?? 0, locale: app()->getLocale())]);
@endphp
<x-homepage-block name="search">
    <div class="homepage-block-search-header">
        <h2 class="homepage-block-search-title">{{ $theme->text('search_block_title') }}</h2>
        @if ($description !== '')
            <p class="homepage-block-search-desc">{{ $description }}</p>
        @endif
    </div>
    <div class="homepage-block-search-main">
        <form action="{{ $searchUrl }}" class="homepage-block-search-form" method="get" role="search">
            <label for="homepage-block-search-input" class="sr-only">{{ __('common.search') }}</label>
            <x-icons.search />
            <input type="search" name="query" id="homepage-block-search-input" placeholder="{{ __('submissions.search.searchBy') }}">
        </form>
    </div>
</x-homepage-block>
