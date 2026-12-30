{{-- Below a press or a server on the page of the site. --}}
@props(['context'])

<ul class="links">
    <li class="view"><a href="{{ url($context->path) }}">{{ __('site.journalView') }}</a></li>
</ul>
