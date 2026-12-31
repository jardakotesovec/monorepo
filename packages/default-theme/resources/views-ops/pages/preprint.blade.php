@use('App\Enums\RelationStatus')
@use('Pkp\Core\Localization\Dates')
@use('Pkp\Core\Website\License')
@php
    $license = filled($publication->license_url) ? new License($publication->license_url) : null;
    $copyright = $publication->copyright_holder->isEmpty() ? null : __('submission.copyrightStatement', [
        'copyrightHolder' => $publication->copyright_holder, 'copyrightYear' => $publication->copyright_year,
    ]);
@endphp
<x-layout :$head>
    <div class="page page_preprint">
        <x-breadcrumbs :current="$publication->section?->title ?? __('common.publication')" />

        <article class="obj_preprint_details">
            @if ($isPreview)
                <div class="cmp_notification notice"><x-html :value="$workflowUrl === null ? __('plugins.themes.default.preview') : __('submission.viewingPreview', ['url' => $workflowUrl])" /></div>
            @elseif ($preprint->isOutdated())
                <div class="cmp_notification notice">
                    <x-html :value="__('submission.outdatedVersion', [
                        'datePublished' => Dates::short($publication->date_published, $context),
                        'urlRecentVersion' => $preprint->submission->currentPublication->url(),
                    ])" />
                </div>
            @endif
            {{-- Crossref asks for a link to the published article, --}}
            @if ($publication->relation_status === RelationStatus::Published)
                <div class="cmp_notification notice">
                    {{ __('publication.relation.published') }}
                    @if (filled($publication->vor_doi))
                        <br>
                        {{ __('publication.relation.vorDoi') }}
                        <span class="value"><a href="{{ $publication->vor_doi }}">{{ $publication->vor_doi }}</a></span>
                    @endif
                </div>
            @endif

            {{-- and to say at the top that this is not one. --}}
            <span class="preprint_label">{{ __('common.publication') }}</span>
            <span class="separator">{{ __('navigation.breadcrumbSeparator') }}</span>
            <span class="preprint_version">{{ __('submission.versionIdentity', [
                'datePublished' => $publication->date_published ? Dates::short($publication->date_published, $context) : '',
                'version' => $publication->versionName(),
            ]) }}</span>

            <h1 class="page_title"><x-title :value="$publication->mainTitle()" :locale="$publication->title->bestLocale()" /></h1>
            @if (! $publication->subtitle->isEmpty())
                <h2 class="subtitle"><x-title :value="$publication->subtitle" /></h2>
            @endif

            <div class="row">
                <div class="main_entry">
                    <x-work.contributors :contributors="$publication->contributors" />
                    @if ($preprint->doi)
                        <x-metadata-blocks.doi heading="h2" :url="$preprint->doi->url()" />
                    @endif
                    @if ($keywords = $publication->keywords->best())
                        <x-metadata-blocks.keywords heading="h2" :keywords="array_column($keywords, 'name')" />
                    @endif
                    <x-work.amendment :$publication />
                    @if (! $publication->abstract->isEmpty())
                        <section class="item abstract">
                            <h2 class="label">{{ __('common.abstract') }}</h2>
                            <x-html :value="$publication->abstract" />
                        </section>
                    @endif
                    @if (! $publication->plain_language_summary->isEmpty())
                        <section class="item abstract">
                            <h2 class="label">{{ __('submission.plainLanguageSummary') }}</h2>
                            <x-html :value="$publication->plain_language_summary" />
                        </section>
                    @endif
                    <x-slot-for name="work.main" :work="$preprint" />
                    @if ($downloads !== null)
                        <x-usage-chart :$downloads :since="$preprint->firstPublished" />
                    @endif
                    <x-work.biographies :contributors="$publication->contributors" />
                    <x-work.references :citations="$publication->citations" :data="$publication->dataCitations" />
                </div>

                <div class="entry_details">
                    @if ($cover)
                        <div class="item cover_image">
                            <div class="sub_item"><img src="{{ $cover['url'] }}" alt="{{ $cover['altText'] }}"></div>
                        </div>
                    @endif
                    @if ($galleys->isNotEmpty())
                        <div class="item galleys">
                            <h2 class="pkp_screen_reader">{{ __('submission.downloads') }}</h2>
                            <ul class="value galleys_links">
                                @foreach ($galleys as $galley)
                                    <li><x-galley-link :$galley /></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($supplementaryGalleys->isNotEmpty())
                        <div class="item galleys">
                            <h3 class="pkp_screen_reader">{{ __('submission.additionalFiles') }}</h3>
                            <ul class="value supplementary_galleys_links">
                                @foreach ($supplementaryGalleys as $galley)
                                    <li><x-galley-link :$galley supplementary /></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($publication->isPublished())
                        <div class="item published">
                            <x-metadata-blocks.date-published heading="h2" :date="$publication->date_published" :first="$preprint->firstPublished" :is-update="$preprint->isUpdate()" />
                            <x-metadata-blocks.version heading="h2" :$publication :versions="$preprint->versions" />
                        </div>
                    @endif
                    @if ($publication->categories->isNotEmpty())
                        <div class="item categories">
                            <x-metadata-blocks.categories heading="h2" :categories="$publication->categories" />
                        </div>
                    @endif
                    <x-slot-for name="work.actions" :work="$preprint" />
                    @if (! $publication->data_availability->isEmpty())
                        <x-metadata-blocks.data-availability heading="h2" :statement="$publication->data_availability" />
                    @endif
                    @if (! $publication->funding_statement->isEmpty())
                        <x-metadata-blocks.funding-statement heading="h2" :statement="$publication->funding_statement" />
                    @endif
                    @if ($preprint->submission->funders->isNotEmpty())
                        <x-metadata-blocks.funders heading="h2" :funders="$preprint->submission->funders" />
                    @endif
                    @if (filled($publication->license_url) || ! $context->license_terms->isEmpty())
                        <x-metadata-blocks.license heading="h2" :$license :$copyright :terms="$context->license_terms" />
                    @endif
                    {{-- Of plugins, see contents() of the theme. --}}
                    @foreach ($sidebar as $block)
                        <x-shown-block :$block heading="h2" />
                    @endforeach
                    <x-slot-for name="work.sidebar" :work="$preprint" />
                </div>
            </div>
        </article>

        <x-slot-for name="work.footer" :work="$preprint" />
    </div>
</x-layout>
