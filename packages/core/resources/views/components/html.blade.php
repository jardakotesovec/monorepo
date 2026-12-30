{{--
Rich text from a person. It is cleaned here, whatever is in the database.

    <x-html :value="$article->abstract" />
    <x-html :value="$name" inline />              only simple markup, for one line
    <x-html :value="$context->page_footer" trusted />   as it is: only what managers alone can write

A value in several languages is marked with its language if it is not that of the page.
--}}
@use('Pkp\Core\Support\Html')
@use('Pkp\Core\Support\Localized')
@props(['value', 'inline' => false, 'trusted' => false])
@php
    $html = match (true) {
        $trusted => (string) $value,
        $inline => Html::inline((string) $value),
        default => Html::clean((string) $value),
    };

    // Not {!! !!}, because after that comes a line break.
    echo Html::inLanguage($html, $value instanceof Localized ? $value->bestLocale() : null, $inline ? 'bdi' : 'div');
@endphp
