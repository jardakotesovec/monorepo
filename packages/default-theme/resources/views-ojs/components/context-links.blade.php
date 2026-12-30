{{-- Below a journal on the page of the site. --}}
@props(['context'])

<ul class="links">
    <li class="view"><a href="{{ url($context->path) }}">{{ __('site.journalView') }}</a></li>
    <li class="current"><a href="{{ url("$context->path/issue/current") }}">{{ __('site.journalCurrent') }}</a></li>
</ul>
