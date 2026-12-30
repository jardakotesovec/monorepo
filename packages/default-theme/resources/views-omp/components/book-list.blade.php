{{--
Books in rows of two. Those that are featured come first, and each has a row for itself.

    <x-book-list :title="__('catalog.newReleases')" :books="$newReleases" :covers="$newReleaseCovers" />
--}}
@props([
    /** Null: that of the page is enough */
    'title' => null,
    'books',
    /** Pictures by the id of the version, see App\Catalog\Covers */
    'covers',
    /** @var list<int> numbers of submissions */
    'featured' => [],
])
@php
    $heading = $title === null ? 'h2' : 'h3';
    [$first, $others] = $books->partition(fn ($book) => in_array($book->submission_id, $featured, true));
@endphp

<div class="cmp_monographs_list">
    @if ($title !== null)
        <h2 class="title">{{ $title }}</h2>
    @endif
    @foreach ($first as $book)
        <x-book-summary :$book :cover="$covers[$book->id]" :$heading featured />
    @endforeach
    @foreach ($others->chunk(2) as $row)
        <div class="row">
            @foreach ($row as $book)
                <x-book-summary :$book :cover="$covers[$book->id]" :$heading />
            @endforeach
        </div>
    @endforeach
</div>
