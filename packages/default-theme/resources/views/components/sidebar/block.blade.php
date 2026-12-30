{{-- Around every block of the sidebar. --}}
@props([
    'title',
    /** False: only screen readers read the title */
    'showsTitle' => true,
])

<div {{ $attributes->class('pkp_block') }}>
    <h2 class="{{ $showsTitle ? 'title' : 'pkp_screen_reader' }}">{{ $title }}</h2>
    <div class="content">{{ $slot }}</div>
</div>
