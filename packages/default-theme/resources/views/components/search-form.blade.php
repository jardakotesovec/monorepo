{{-- The form of the search page. What was looked for is in it, and stays in the address. --}}
@props([
    /** @var Pkp\Core\Search\SearchForm */
    'form',
    'action',
    /** @var array{years: list<int>, contexts: ?iterable, sections: array<int, string>, categories: array<int, string>} */
    'choices',
])

<form class="cmp_form" method="get" action="{{ $action }}" role="search">
    {{-- Filters of a link that this form has no field for. --}}
    @foreach (['author' => $form->author ?: [], ...$form->texts, ...$form->lists, 'sectionIds' => $form->sectionIds, 'categoryIds' => $form->categoryIds] as $name => $values)
        @foreach ((array) $values as $value)
            <input type="hidden" name="{{ is_array($values) ? $name.'[]' : $name }}" value="{{ $value }}">
        @endforeach
    @endforeach

    <div class="search_input">
        <label for="query">{{ __('search.searchFor') }}</label>
        <input type="text" id="query" name="query" value="{{ $form->text }}" class="query">
    </div>
    <fieldset class="search_advanced">
        <legend>{{ __('search.advancedFilters') }}</legend>
        <div class="date_range">
            <div class="from"><x-date-select name="dateFrom" :legend="__('search.dateFrom')" :value="$form->from" :years="$choices['years']" /></div>
            <div class="to"><x-date-select name="dateTo" :legend="__('search.dateTo')" :value="$form->to" :years="$choices['years']" /></div>
        </div>
        <div class="additional_options">
            @if (count($choices['contexts'] ?? []) > 1)
                <label class="label label_contexts" for="searchContext">{{ __('search.journal') }}</label>
                <select name="searchContext" id="searchContext">
                    <option value=""></option>
                    @foreach ($choices['contexts'] as $context)
                        <option value="{{ $context->id }}" @selected($context->id === $form->contextId)>{{ $context->name }}</option>
                    @endforeach
                </select>
            @endif
        </div>
        <x-slot-for name="search.form" :$form />
    </fieldset>
    <div class="submit"><button class="submit" type="submit">{{ __('common.search') }}</button></div>
</form>
