{{--
A block that managers have chosen, see Blocks. What it is given beside the block goes to its view.

    <x-shown-block :$block heading="h2" />
--}}
@use('Pkp\Core\Website\OptionalParts')
@props(['block'])
{{ app(OptionalParts::class)->render($block->view, [...$block->data, ...$attributes->getAttributes()]) }}
