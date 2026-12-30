{{-- Around every block of the home page. The name of the block is in its class names. --}}
@props(['name'])

<section {{ $attributes->class(['homepage-block', "homepage-block-$name"]) }}>
    {{ $slot }}
</section>
