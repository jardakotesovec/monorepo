{{--
A title, which may have italics and the like. For an attribute use App\Support\Html::text().

    <x-title :value="$highlight->title" />
    <x-title :value="$article->fullTitle()" :locale="$article->title->bestLocale()" />
--}}
@use('App\Support\Html')
@use('App\Support\Localized')
@props([
    'value',
    /** Of the text. A value in several languages knows it itself */
    'locale' => null,
])
@php
    // Not {!! !!}, because after that comes a line break.
    echo Html::inLanguage(Html::inline((string) $value), $value instanceof Localized ? $value->bestLocale() : $locale);
@endphp
