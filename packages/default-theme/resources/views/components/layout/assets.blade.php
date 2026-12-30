{{-- The styles and scripts of every page. A picture of the home page can fill the header of all pages. --}}
@props(['frame'])
@vite(['packages/default-theme/resources/less/'.config('pkp.app').'.less', 'packages/default-theme/resources/js/main.js'], 'build-site')
@if ($frame->homepageImage && $theme->option('use_homepage_image_as_header'))
    <style>.pkp_structure_head { background: center / cover no-repeat url("{{ $frame->homepageImage['url'] }}"); }</style>
@endif
