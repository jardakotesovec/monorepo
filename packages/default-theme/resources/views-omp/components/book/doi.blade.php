@props(['doi'])

<div class="item doi">
    <span class="label">
        {{ __('doi.readerDisplayName') }}
    </span>
    <span class="value"><a href="{{ $doi->url() }}">{{ $doi->url() }}</a></span>
</div>
