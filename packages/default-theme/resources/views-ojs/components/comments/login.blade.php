{{-- Leads to the login and back to the comments. --}}
@use('Pkp\Core\Routing\Page')
<a {{ $attributes->class('PkpButton') }} href="{{ Page::here('login', ['source' => parse_url(url(request()->path()), PHP_URL_PATH).'#public-comments']) }}">{{ __('userComment.login') }}</a>
