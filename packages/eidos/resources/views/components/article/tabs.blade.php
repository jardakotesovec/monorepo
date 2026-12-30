{{--
The parts of the page of an article. The links work without a script, which only saves
loading the page again. A slot has the name of its tab.

@see packages/eidos/resources/js/tabs.js
--}}
@use('Illuminate\Support\Str')
@props([
    /** @var list<App\Website\ArticleTab> */
    'tabs',
    'active',
    /** Address of the page */
    'url',
    /** Numbers next to the names of tabs */
    'counts' => [],
])

<div class="article-tabs-wrapper article-tabs" data-tabs="section">
    <nav class="article-tabs-list" aria-label="{{ __('submission.publication') }}">
        <div class="article-tabs-list-triggers">
            @foreach ($tabs as $tab)
                <a class="article-tabs-trigger" href="{{ $url }}?section={{ $tab->value }}" data-tab="{{ $tab->value }}" @if ($tab === $active) aria-current="true" @endif>
                    <span class="article-tabs-trigger-icon"><x-dynamic-component :component="'icons.menubar-'.$tab->value" /></span>
                    <span class="article-tabs-trigger-name">
                        {{ $tab->label() }}
                        @if ($counts[$tab->value] ?? 0)
                            <span class="article-tabs-trigger-count">{{ $counts[$tab->value] }}</span>
                        @endif
                    </span>
                </a>
            @endforeach
        </div>
        <details class="article-tabs-popover" data-closes-outside>
            <summary class="article-tabs-popover-trigger">
                <span class="sr-only">{{ __('list.expand') }}</span>
                <span class="article-tabs-popover-trigger-icon"><x-icons.menubar-expand /></span>
            </summary>
            <div class="article-tabs-popover-items">
                @foreach ($tabs as $tab)
                    <a class="article-tabs-popover-item" href="{{ $url }}?section={{ $tab->value }}" data-tab="{{ $tab->value }}" @if ($tab === $active) aria-current="true" @endif>
                        <span class="article-tabs-popover-item-icon"><x-dynamic-component :component="'icons.menubar-'.$tab->value" /></span>
                        <span class="article-tabs-popover-item-label">
                            <span class="article-tabs-popover-item-label-text">{{ $tab->label() }}</span>
                            @if ($counts[$tab->value] ?? 0)
                                <span class="article-tabs-popover-item-count">{{ $counts[$tab->value] }}</span>
                            @endif
                        </span>
                    </a>
                @endforeach
            </div>
        </details>
    </nav>

    @foreach ($tabs as $tab)
        <section class="article-tabs-content" data-panel="{{ $tab->value }}" aria-labelledby="{{ $tab->value }}" @if ($tab !== $active) hidden @endif>
            <h2 class="article-tabs-title" id="{{ $tab->value }}" tabindex="-1">
                {{ $tab->label() }}
                @if ($counts[$tab->value] ?? 0)
                    <span class="article-tabs-title-count">{{ $counts[$tab->value] }}</span>
                @endif
            </h2>
            {{ ${Str::camel($tab->value)} }}
        </section>
    @endforeach
</div>
