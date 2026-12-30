{{-- The picture of a book, or one that stands for all that have none. --}}
@props([
    /** @var array{url: string|null, altText: string|null}|null see App\Catalog\Covers */
    'cover',
    /** What it says without a text of its own. A link that is only a picture has no other name */
    'title' => '',
])
<img src="{{ $cover['url'] ?? Vite::asset('packages/default-theme/resources/images/book-default.png', 'build-site') }}" alt="{{ ($cover['altText'] ?? '') ?: Pkp\Core\Support\Html::text($title) }}">
