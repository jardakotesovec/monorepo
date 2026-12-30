{{--
Links to the page before and after. The second form is for lists that do not have the page in the query of the address.
    <x-pagination :paginator="$issues" />
    <x-pagination :paginator="$issues" :url="fn (int $page) => url('…')" />
--}}
@props([
    'paginator',
    'url' => null,
    /** Also if there is only one page */
    'alwaysCounts' => false,
])
@php
    $url ??= $paginator->url(...);
    $page = $paginator->currentPage();
@endphp

@if ($alwaysCounts || $paginator->hasPages())
    <nav class="cmp_pagination" aria-label="{{ __('common.pagination.label') }}">
        @if ($page > 1)
            <a class="prev" href="{{ $url($page - 1) }}">{{ __('help.previous') }}</a>
        @endif
        <span class="current">{{ __('common.pagination', ['start' => $paginator->firstItem(), 'end' => $paginator->lastItem(), 'total' => $paginator->total()]) }}</span>
        @if ($paginator->hasMorePages())
            <a class="next" href="{{ $url($page + 1) }}">{{ __('help.next') }}</a>
        @endif
    </nav>
@endif
