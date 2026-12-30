{{--
Which part of a long list this is, with links to ten pages around it. For lists of works; others have <x-pagination>.

    <x-page-links :paginator="$articles" :$url />
--}}
@props([
    'paginator',
    /** The address by the number of the page, if it is not only in the query */
    'url' => null,
])
@php
    $url ??= $paginator->url(...);
    [$page, $last] = [$paginator->currentPage(), $paginator->lastPage()];
    $first = max($page - 5, 1);
    $links = [
        ...($page > 1 ? [['<<', 1], ['<', $page - 1]] : []),
        ...array_map(fn (int $number) => [$number, $number], range($first, min($first + 9, $last))),
        ...($page < $last ? [['>', $page + 1], ['>>', $last]] : []),
    ];
@endphp

{{ __('navigation.items', ['from' => $paginator->firstItem() ?? 0, 'to' => $paginator->lastItem() ?? 0, 'total' => $paginator->total()]) }}
@if ($last > 1)
    {{-- In one line, as every space between them would be seen. --}}
    @foreach ($links as [$label, $number])@if ($label === $page)<strong>{{ $label }}</strong>@else<a href="{{ $url($number) }}">{{ $label }}</a>@endif&nbsp;@endforeach
@endif
