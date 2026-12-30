{{-- The form of the search page: one field. --}}
@props([
    /** @var Pkp\Core\Search\SearchForm */
    'form',
    'action',
])

<form class="pkp_search" action="{{ $action }}" method="get" role="search" aria-label="{{ __('submission.search') }}">
    <label for="query">{{ __('common.searchQuery') }}</label>
    <input name="query" id="query" value="{{ $form->text }}" type="search">
    <x-slot-for name="search.form" :$form />
    <button class="cmp_button" type="submit">{{ __('common.search') }}</button>
</form>
