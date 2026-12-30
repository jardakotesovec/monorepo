{{--
What readers wrote about a work, version by version, and the form for more. comments.js opens the versions and the
menus, and sends the forms without loading the page again.
--}}
@props([
    /** @var list<App\Queries\VersionComments> the latest version first */
    'versions',
    /** Where new ones are sent. What one does with a comment has its number behind that */
    'formUrl',
    'canComment' => false,
])

<section id="public-comments" class="item comments">
    <h2 class="label">{{ __('userComment.commentsOnThisPublication') }}</h2>
    <section class="PkpComments" aria-label="{{ __('userComment.comments') }}">
        <div class="PkpAccordionRoot">
            @foreach ($versions as $version)
                <x-comments.version :of="$version" :is-latest="$loop->first" :$formUrl :$canComment />
            @endforeach
        </div>
    </section>
</section>

@vite('packages/default-theme/resources/js/comments.js', 'build-site')
