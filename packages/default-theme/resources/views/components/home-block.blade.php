{{--
One part of the home page, if it has something to show. It loads what it needs, so nothing else has to name it.

    <x-home-block name="highlights" :of="$context" />
--}}
@use('Pkp\Core\Website\Blocks\Blocks')
@props([
    /** Of a HomepageBlock, without "homepage-blocks." */
    'name',
    /** @var Pkp\Core\Models\Context|Pkp\Core\Models\Site */
    'of',
])

@foreach (app(Blocks::class)->homepage(["homepage-blocks.$name"], $of) as $block)
    <x-shown-block :$block />
@endforeach
