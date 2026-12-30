{{-- The form of the search page. What was looked for is in it, and stays in the address. --}}
@use('Pkp\Core\Search\SearchForm')
@props([
    /** @var Pkp\Core\Search\SearchForm */
    'form',
    'action',
    /** @var array{years: list<int>, journals: ?iterable, sections: array<int, string>, categories: array<int, string>} */
    'choices',
])

@php
    $labels = [
        'title' => __('search.title'), 'abstract' => __('search.abstract'), 'body' => __('search.fullText'),
        'keywords' => __('common.keywords'), 'subjects' => __('common.subjects'), 'funders' => __('submission.funders'), 'reviewers' => __('user.role.reviewers'),
    ];
    $sorts = [
        'relevance' => __('search.results.orderBy.relevance'),
        '-publicationDate' => __('catalog.sortBy.datePublishedDesc'), 'publicationDate' => __('catalog.sortBy.datePublishedAsc'),
        'title' => __('catalog.sortBy.titleAsc'), '-title' => __('catalog.sortBy.titleDesc'),
    ];
    $without = fn (string $name) => rtrim($action.'?'.http_build_query(Illuminate\Support\Arr::except($form->parameters(), $name)), '?');
@endphp

<form {{ $attributes->class(['search-form', 'search-form-has-query' => ! $form->isEmpty()]) }} method="get" action="{{ $action }}" role="search">
    <div class="search-input-wrapper">
        <label for="search-input" class="sr-only">{{ __('search.searchFor') }}</label>
        <x-icons.search />
        <input type="search" name="query" id="search-input" class="search-input" placeholder="{{ __('submissions.search.searchBy') }}" value="{{ $form->text }}">
    </div>

    @if ($form->texts !== [] || $form->lists !== [])
        <ul class="search-form-conditions">
            @foreach ([...$form->texts, ...$form->lists] as $name => $values)
                <li class="search-form-condition">
                    <span>{{ __('semicolon', ['label' => $labels[$name]]) }} {{ implode(', ', (array) $values) }}</span>
                    <a href="{{ $without($name) }}" class="search-form-condition-remove" aria-label="{{ __('common.removeItem', ['item' => $labels[$name]]) }}"><x-icons.close /></a>
                    @foreach ((array) $values as $value)
                        <input type="hidden" name="{{ is_array($values) ? $name.'[]' : $name }}" value="{{ $value }}">
                    @endforeach
                </li>
            @endforeach
        </ul>
    @endif

    <fieldset class="search-form-filters-fieldset">
        <legend class="search-form-filters-legend">{{ __('search.advancedFilters') }}</legend>
        <div class="search-form-filters">
            <x-date-select name="dateFrom" :legend="__('search.dateFrom')" :value="$form->from" :years="$choices['years']" />
            <x-date-select name="dateTo" :legend="__('search.dateTo')" :value="$form->to" :years="$choices['years']" />
            <div class="search-form-field">
                <label for="search-author">{{ __('search.author') }}</label>
                <input type="text" name="author" id="search-author" value="{{ $form->author }}">
            </div>
            @if (count($choices['contexts'] ?? []) > 1)
                <div class="search-form-field">
                    <label for="search-journal">{{ __('search.journal') }}</label>
                    <select name="searchContext" id="search-journal">
                        <option value="">{{ __('search.allJournals') }}</option>
                        @foreach ($choices['contexts'] as $context)
                            <option value="{{ $context->id }}" @selected($context->id === $form->contextId)>{{ $context->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            @foreach (['sectionIds' => ['section.sections', 'sections'], 'categoryIds' => ['category.category', 'categories']] as $name => [$label, $key])
                @php($chosen = $name === 'sectionIds' ? $form->sectionIds : $form->categoryIds)
                @if (count($choices[$key]) > 1 || $chosen !== [])
                    <details class="search-form-choices" @if ($chosen !== []) open @endif>
                        <summary>{{ __($label) }}<x-icons.chevron-down /></summary>
                        <fieldset>
                            <legend class="sr-only">{{ __($label) }}</legend>
                            @foreach ($choices[$key] as $id => $title)
                                <label class="search-form-choice">
                                    <input type="checkbox" name="{{ $name }}[]" value="{{ $id }}" @checked(in_array($id, $chosen, true))>
                                    {{ $title }}
                                </label>
                            @endforeach
                        </fieldset>
                    </details>
                @endif
            @endforeach
            <x-slot-for name="search.form" :$form />
        </div>
    </fieldset>

    <div class="search-form-field">
        <label for="search-sort">{{ __('search.results.orderBy') }}</label>
        <select name="sort" id="search-sort">
            @foreach ($sorts as $value => $label)
                <option value="{{ $value === 'relevance' ? '' : $value }}" @selected($value === ($form->sort ?? 'relevance'))>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="search-form-footer">
        <button class="search-form-button" type="submit">
            <x-icons.search />
            {{ $form->isEmpty() ? __('common.search') : __('search.searchAgain') }}
        </button>
    </div>
</form>
