{{-- A longer text with a heading, such as the abstract. --}}
@props(['title', 'value'])

<div class="item abstract">
    <h2 class="label">{{ $title }}</h2>
    <div class="value"><x-html :$value /></div>
</div>
