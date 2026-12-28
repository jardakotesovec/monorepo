@props([
    /** @var array<string, string> addresses by name of the option */
    'links',
])

<ul class="share-links">
    @foreach ($links as $option => $url)
        @if ($option === 'copy')
            {{-- Only a script can copy, and it shows the button. --}}
            <li class="share-links-item" hidden data-needs-script>
                <button class="share-link" type="button" data-copy="{{ $url }}">
                    <x-icons.copy />
                    <span>{{ __('submission.howToCite.copyToClipboard') }}</span>
                    <span class="copied" role="status" hidden>{{ __('common.copied') }}</span>
                </button>
            </li>
        @else
            <li class="share-links-item">
                <a class="share-link" href="{{ $url }}" @if ($option !== 'email') target="_blank" rel="noopener" @endif>
                    <x-dynamic-component :component="'icons.'.($option === 'x' ? 'twitter-x' : $option)" />
                    <span>{{ $option === 'email' ? __('email.email') : __('plugins.themes.eidos.share.'.($option === 'x' ? 'twitterX' : $option)) }}</span>
                </a>
            </li>
        @endif
    @endforeach
</ul>
