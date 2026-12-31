@use('Pkp\Core\Localization\Dates')
@use('Pkp\Core\Website\License')
@php
    $parents = [url("$context->path/issue/archive") => __('navigation.archives')];

    if ($issue) {
        $parents[$issue->url()] = $issue->identification();
    }

    [$additional, $primary] = collect($galleys)->partition(fn ($galley) => $galley->isSupplementary);
    $license = filled($publication->license_url) ? new License($publication->license_url) : null;
    $copyright = $publication->copyright_holder->isEmpty() ? null : __('submission.copyrightStatement', [
        'copyrightHolder' => $publication->copyright_holder, 'copyrightYear' => $publication->copyright_year,
    ]);
@endphp
<x-layout :$head>
    <div class="page page_article">
        <x-breadcrumbs :current="$publication->section?->title ?? __('common.publication')" :$parents />

        <article class="obj_article_details">
            @if ($isPreview)
                <div class="cmp_notification notice"><x-html :value="$workflowUrl === null ? __('plugins.themes.default.preview') : __('submission.viewingPreview', ['url' => $workflowUrl])" /></div>
            @elseif ($article->isOutdated())
                <div class="cmp_notification notice">
                    <x-html :value="__('submission.outdatedVersion', [
                        'datePublished' => Dates::short($publication->date_published, $context),
                        'urlRecentVersion' => $article->submission->currentPublication->url(),
                    ])" />
                </div>
            @endif

            <h1 class="page_title"><x-title :value="$publication->mainTitle()" :locale="$publication->title->bestLocale()" /></h1>
            @if (! $publication->subtitle->isEmpty())
                <h2 class="subtitle"><x-title :value="$publication->subtitle" /></h2>
            @endif

            <div class="row">
                <div class="main_entry">
                    <x-work.contributors :contributors="$publication->contributors" />
                    @if ($article->doi)
                        <x-metadata-blocks.doi heading="h2" :url="$article->doi->url()" />
                    @endif
                    @if ($keywords = $publication->keywords->best())
                        <x-metadata-blocks.keywords heading="h2" :keywords="array_column($keywords, 'name')" />
                    @endif
                    <x-work.amendment :$publication />
                    @if (! $publication->abstract->isEmpty())
                        <section class="item abstract">
                            <h2 class="label">{{ __('article.abstract') }}</h2>
                            <x-html :value="$publication->abstract" />
                        </section>
                    @endif
                    @if (! $publication->plain_language_summary->isEmpty())
                        <section class="item abstract">
                            <h2 class="label">{{ __('submission.plainLanguageSummary') }}</h2>
                            <x-html :value="$publication->plain_language_summary" />
                        </section>
                    @endif
                    <x-slot-for name="work.main" :work="$article" />
                    @if ($usage)
                        <x-usage-chart :downloads="$usage->downloadsByMonth" :since="$article->firstPublished" />
                    @endif
                    <x-work.biographies :contributors="$publication->contributors" />
                    <x-work.references :citations="$publication->citations" :data="$publication->dataCitations" />
                    @if ($commentsByVersion)
                        <x-comments :versions="$commentsByVersion" :form-url="url($context->path.'/article/comment/'.$article->address())" :$canComment />
                    @endif
                </div>

                <div class="entry_details">
                    @if ($cover)
                        <x-metadata-blocks.cover-image heading="h2" :cover="$cover['cover']" :url="$cover['url']" />
                    @endif
                    @if ($primary->isNotEmpty())
                        <div class="item galleys">
                            <h2 class="pkp_screen_reader">{{ __('submission.downloads') }}</h2>
                            <ul class="value galleys_links">
                                @foreach ($primary as $galley)
                                    <li><x-galley-link :$galley /></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($jatsUrl)
                        <div class="item jats">
                            <span class="value jats_link"><a class="obj_galley_link xml" href="{{ $jatsUrl }}">{{ __('publication.jats.download') }}</a></span>
                        </div>
                    @endif
                    @if ($additional->isNotEmpty())
                        <div class="item galleys">
                            <h3 class="pkp_screen_reader">{{ __('submission.additionalFiles') }}</h3>
                            <ul class="value supplementary_galleys_links">
                                @foreach ($additional as $galley)
                                    <li><x-galley-link :$galley supplementary /></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="item published">
                        @if ($publication->date_published && $publication->isPublished())
                            <x-metadata-blocks.date-published heading="h2" :date="$publication->date_published" :first="$article->firstPublished" :is-update="$article->isUpdate()" />
                        @endif
                        <x-metadata-blocks.version heading="h2" :$publication :versions="$article->versions" />
                    </div>
                    @if (! $publication->data_availability->isEmpty())
                        <x-metadata-blocks.data-availability heading="h2" :statement="$publication->data_availability" />
                    @endif
                    @if (! $publication->funding_statement->isEmpty())
                        <x-metadata-blocks.funding-statement heading="h2" :statement="$publication->funding_statement" />
                    @endif
                    @if ($issue || $publication->section || $publication->categories->isNotEmpty() || filled($publication->article_number))
                        <div class="item issue">
                            @if ($issue)
                                <x-metadata-blocks.issue heading="h2" :$issue />
                            @endif
                            @if ($publication->section)
                                <x-metadata-blocks.section heading="h2" :name="$publication->section->name()" />
                            @endif
                            @if ($publication->categories->isNotEmpty())
                                <x-metadata-blocks.categories heading="h2" :categories="$publication->categories" />
                            @endif
                            @if (filled($publication->article_number))
                                <x-metadata-blocks.article-number heading="h2" :number="$publication->article_number" />
                            @endif
                        </div>
                    @endif
                    @if ($article->submission->funders->isNotEmpty())
                        <x-metadata-blocks.funders heading="h2" :funders="$article->submission->funders" />
                    @endif
                    @if ($commentsByVersion)
                        <x-comments.summary :count="$commentCount" />
                    @endif
                    @if (filled($publication->license_url) || ! $context->license_terms->isEmpty())
                        <x-metadata-blocks.license heading="h2" :$license :$copyright :terms="$context->license_terms" />
                    @endif
                    <x-slot-for name="work.actions" :work="$article" />
                    @stack('beside-article')
                    {{-- Of plugins, see contents() of the theme. --}}
                    @foreach ($sidebar as $block)
                        <x-shown-block :$block heading="h2" />
                    @endforeach
                    <x-slot-for name="work.sidebar" :work="$article" />
                </div>
            </div>
        </article>

        <x-slot-for name="work.footer" :work="$article" />
    </div>
</x-layout>
