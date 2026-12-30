{{--
The way from the home page to this one.

    <x-breadcrumbs :current="$title" />
    <x-breadcrumbs :current="$announcement->title" :parents="[$listUrl => __('announcement.announcements')]" />
--}}
@props([
    'current',
    /** Titles of the pages between, by address */
    'parents' => [],
])

<nav {{ $attributes->class('cmp_breadcrumbs') }} aria-label="{{ __('navigation.breadcrumbLabel') }}">
    <ol>
        @foreach ([url(app(Pkp\Core\Support\CurrentContext::class)->get()->path ?? '/') => __('common.homepageNavigationLabel'), ...$parents] as $url => $title)
            <li>
                <a href="{{ $url }}"><x-text :value="$title" /></a>
                <span class="separator">{{ __('navigation.breadcrumbSeparator') }}</span>
            </li>
        @endforeach
        <li class="current">
            <span aria-current="page"><x-text :value="$current" /></span>
        </li>
    </ol>
</nav>
