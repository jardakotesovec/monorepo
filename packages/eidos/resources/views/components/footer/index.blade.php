@php($context = $frame->context())
<footer class="footer">
    <div class="footer-inner" id="skip-to-footer" tabindex="-1">
        <h2 class="footer-block footer-name">{{ $frame->name }}</h2>
        <div class="footer-blocks">
            <div class="footer-block footer-block-masthead">
                @if (! $frame->owner->page_footer->isEmpty())
                    <div class="footer-description html-text"><x-html :value="$frame->owner->page_footer" trusted /></div>
                @elseif (! $frame->description->isEmpty())
                    <x-reveal :lines="30" class="footer-description html-text"><x-html :value="$frame->description" trusted /></x-reveal>
                @endif

                @if ($context?->print_issn || $context?->online_issn)
                    <dl class="footer-metadata">
                        @if ($context->print_issn)
                            <div class="footer-metadata-item">
                                <dt class="footer-metadata-title">{{ __('journal.issn') }}</dt>
                                <dd>{{ $context->print_issn }}</dd>
                            </div>
                        @endif
                        @if ($context->online_issn)
                            <div class="footer-metadata-item">
                                <dt class="footer-metadata-title">{{ __('metadata.property.displayName.eissn') }}</dt>
                                <dd>{{ $context->online_issn }}</dd>
                            </div>
                        @endif
                    </dl>
                @endif

                <nav class="footer-links" aria-label="{{ __('plugins.themes.eidos.nav.contactAndPolicyMenu') }}">
                    @if ($frame->menu('policy') !== [])
                        <x-menu :items="$frame->menu('policy')" />
                    @else
                        <ul class="menu">
                            @if ($frame->hasPrivacyStatement())
                                <li class="menu-item">
                                    <a class="menu-button" href="{{ $frame->url('about/privacy') }}">{{ __('about.privacyStatement') }}</a>
                                </li>
                            @endif
                            @if ($context !== null)
                                <li class="menu-item">
                                    <a class="menu-button" href="{{ $frame->url('about/contact') }}">{{ __('about.contact') }}</a>
                                </li>
                            @endif
                        </ul>
                    @endif
                </nav>
            </div>
            @if ($frame->menu('primary') !== [])
                <nav class="footer-block footer-block-menu" aria-label="{{ __('plugins.themes.eidos.nav.mainMenuBottom') }}">
                    <x-menu :items="$frame->menu('primary')" />
                </nav>
            @endif
            @if ($frame->menu('user') !== [])
                <nav class="footer-block footer-block-menu" aria-label="{{ __('plugins.themes.eidos.nav.userMenuBottom') }}">
                    <x-menu :items="$frame->menu('user')" />
                </nav>
            @endif
        </div>

        @if ($frame->sidebar !== [])
            <div class="footer-sidebar">
                @foreach ($frame->sidebar as $block)
                    <x-shown-block :$block />
                @endforeach
            </div>
        @endif
        <x-slot-for name="site.footer" />
    </div>
    <x-footer.btm />
</footer>
