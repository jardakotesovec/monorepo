{{--
A part of the page that a Vue component takes over, see packages/core/resources/js/site/islands.js.
What is inside shows until then, and stays without JavaScript.

    <x-island name="comments" :props="['articleId' => $article->id]">
        <p>…</p>
    </x-island>
--}}
@props(['name', 'props' => []])
<div {{ $attributes->merge(['data-island' => $name, 'data-props' => json_encode($props, JSON_THROW_ON_ERROR)]) }}>{{ $slot }}</div>
