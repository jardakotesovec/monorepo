{{-- Around every block of the sidebar. --}}
@props([
    'title',
    /** False: only screen readers read the title */
    'showsTitle' => true,
])

<section {{ $attributes->class('pkp_block') }}>
    <h2 @class(['title', 'sr-only' => ! $showsTitle])>{{ $title }}</h2>
    <div class="content">{{ $slot }}</div>
</section>
