{{--
Links to the other pages of a list. The second form is for lists that do not have the page in the query of the address.
    <x-pagination :paginator="$issues" />
    <x-pagination :paginator="$issues" :url="fn (int $page) => url('…')" />
--}}
@props(['paginator', 'url' => null])
@use('Illuminate\Pagination\UrlWindow')
@php
    $url ??= $paginator->url(...);
    $current = $paginator->currentPage();
    $parts = array_filter(UrlWindow::make($paginator->onEachSide(1)));
@endphp

@if ($paginator->hasPages())
    <nav class="pagination" aria-label="{{ __('common.pagination.label') }}">
        <a
            class="pagination-text-link tab-focus"
            aria-label="{{ __('common.pagination.previous') }}"
            @if ($current > 1) href="{{ $url($current - 1) }}" rel="prev" @else role="link" aria-disabled="true" @endif
        >
            <x-icons.chevron-left />
            {{ __('common.back') }}
        </a>
        <ul class="pagination-pages">
            @foreach ($parts as $pages)
                @unless ($loop->first)
                    <li><span class="pagination-skip" aria-hidden="true">···</span></li>
                @endunless
                @foreach (array_keys($pages) as $page)
                    <li>
                        <a
                            class="pagination-page"
                            aria-label="{{ __('common.pagination.goToPage', ['page' => $page]) }}"
                            @if ($page === $current) role="link" aria-current="page" aria-disabled="true" @else href="{{ $url($page) }}" @endif
                        >{{ $page }}</a>
                    </li>
                @endforeach
            @endforeach
        </ul>
        <a
            class="pagination-text-link tab-focus"
            aria-label="{{ __('common.pagination.next') }}"
            @if ($paginator->hasMorePages()) href="{{ $url($current + 1) }}" rel="next" @else role="link" aria-disabled="true" @endif
        >
            {{ __('help.next') }}
            <x-icons.chevron-right />
        </a>
    </nav>
@endif
