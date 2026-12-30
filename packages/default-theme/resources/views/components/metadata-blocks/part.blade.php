{{-- One entry with its name, in a box that several share, see <div class="item issue"> in views-ojs/pages/article.blade.php. --}}
@props(['heading', 'title'])

<section {{ $attributes->class('sub_item') }}>
    <{{ $heading }} class="label">{{ $title }}</{{ $heading }}>
    <div class="value">{{ $slot }}</div>
</section>
