{{-- The frame of a block. The article above its text and in the table of its metadata shows it with other styles. --}}
@props(['slug', 'heading', 'title' => null])

<div class="metadata-block metadata-block-id-{{ $slug }}">
    @if ($title)
        <{{ $heading }} class="metadata-block-title">{{ $title }}</{{ $heading }}>
    @endif
    <div class="metadata-block-content">
        {{ $slot }}
    </div>
</div>
