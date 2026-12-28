{{-- Volume and number, year and title of an issue, one below the other. Each can be switched off for the issue. --}}
@props([
    'issue',
    /** Of the class names */
    'prefix',
])

@php
    $number = $issue->volumeAndNumber();
    $year = $issue->show_year ? $issue->year : null;
    $title = $issue->show_title && ! $issue->title->isEmpty() ? $issue->title : null;
@endphp
@if (filled($number) || (blank($year) && $title === null))
    <span class="{{ $prefix }}-vol">{{ filled($number) ? $number : $issue->identification() }}</span>
@endif
@if (filled($year))
    <span class="{{ $prefix }}-year">{{ $year }}</span>
@endif
@if ($title !== null)
    <span class="{{ $prefix }}-title"><x-text :value="$title" /></span>
@endif
