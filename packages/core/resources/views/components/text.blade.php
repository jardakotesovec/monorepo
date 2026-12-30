{{--
A text without markup. It is marked with its language if it is not that of the page.

    <x-text :value="$category->title" />
--}}
@use('Pkp\Core\Support\Html')
@use('Pkp\Core\Support\Localized')
@props(['value'])
@php
    // Not {!! !!}, because after that comes a line break.
    echo Html::inLanguage(e($value), $value instanceof Localized ? $value->bestLocale() : null);
@endphp
