{{-- A book in a list. --}}
@props([
    /** @var Pkp\Core\Models\Publication with its submission and context */
    'book',
    'cover',
    'heading',
    'featured' => false,
])

<div @class(['obj_monograph_summary', 'is_featured' => $featured])>
    <a href="{{ $book->url() }}" class="cover"><x-book-cover :$cover :title="$book->fullTitle()" /></a>
    @if (filled($book->series_position))
        <div class="seriesPosition">{{ $book->series_position }}</div>
    @endif
    <{{ $heading }} class="title"><a href="{{ $book->url() }}"><x-title :value="$book->fullTitle()" :locale="$book->title->bestLocale()" /></a></{{ $heading }}>
    <div class="author">{{ $book->authorNames() }}</div>
    <div class="date"><x-date :value="$book->date_published" /></div>
</div>
