@use('Pkp\Core\Localization\Dates')
<x-layout :$head>
    <div class="page page_book">
        <div class="obj_monograph_full">
            <x-book.notice :$book :url="$book->submission->currentPublication?->url()" :$workflowUrl />

            <h1 class="title"><x-title :value="$publication->fullTitle()" :locale="$publication->title->bestLocale()" /></h1>

            <div class="row">
                <div class="main_entry">
                    <x-book.authors :authors="$editors->isEmpty() ? $publication->contributors : $editors" :are-editors="$editors->isNotEmpty()" />
                    @if ($book->doi)
                        <x-book.doi :doi="$book->doi" />
                    @endif
                    @if ($keywords = $publication->keywords->best())
                        <div class="item keywords">
                            <h2 class="label">{{ __('semicolon', ['label' => __('common.keywords')]) }}</h2>
                            <span class="value">{{ implode(__('common.commaListSeparator'), array_column($keywords, 'name')) }}</span>
                        </div>
                    @endif
                    <x-work.amendment :$publication />
                    @if (! $publication->abstract->isEmpty())
                        <x-book.text :title="__('submission.synopsis')" :value="$publication->abstract" />
                    @endif
                    @if (! $publication->plain_language_summary->isEmpty())
                        <x-book.text :title="__('submission.plainLanguageSummary')" :value="$publication->plain_language_summary" />
                    @endif
                    @if ($publication->chapters->isNotEmpty())
                        <x-book.chapters :$publication :files="$filesOfChapters" />
                    @endif
                    <x-slot-for name="work.main" :work="$book" />
                    @if ($downloads !== null)
                        <x-usage-chart :$downloads :since="$book->firstPublished" />
                    @endif
                    <x-book.biographies :authors="$publication->contributors" />
                    <x-work.references :citations="$publication->citations" :data="$publication->dataCitations" />
                </div>

                <div class="entry_details">
                    <div class="item cover"><x-book-cover :$cover /></div>
                    <x-book.files :$files />
                    @if ($publication->date_published)
                        <x-book.dates :date="$publication->date_published" :first="$book->firstPublished" :$context :is-update="$isUpdate">
                            @foreach ($book->versions as $version)
                                @php($name = __('submission.versionIdentity', ['datePublished' => Dates::short($version->date_published, $context), 'version' => $version->versionName()]))
                                <li>@if ($version->is($publication)){{ $name }}@else<a href="{{ $version->url() }}">{{ $name }}</a>@endif</li>
                            @endforeach
                        </x-book.dates>
                    @endif
                    <x-book.shelves :$series :categories="$publication->categories" />
                    @if (! $publication->data_availability->isEmpty())
                        <x-metadata-blocks.data-availability heading="h2" :statement="$publication->data_availability" />
                    @endif
                    @if (! $publication->funding_statement->isEmpty())
                        <x-metadata-blocks.funding-statement heading="h2" :statement="$publication->funding_statement" />
                    @endif
                    @if ($book->submission->funders->isNotEmpty())
                        <x-metadata-blocks.funders heading="h2" :funders="$book->submission->funders" />
                    @endif
                    <x-book.rights :$publication :license="$publication->license_url" :terms="$context->license_terms" />
                    @foreach ($details as $one)
                        <x-book.format-details :details="$one" :is-named="$formats->count() > 1" />
                    @endforeach
                    <x-slot-for name="work.actions" :work="$book" />
                    {{-- Of plugins, see contents() of the theme. --}}
                    @foreach ($sidebar as $block)
                        <x-shown-block :$block heading="h2" />
                    @endforeach
                    <x-slot-for name="work.sidebar" :work="$book" />
                </div>
            </div>
        </div>

        <x-slot-for name="work.footer" :work="$book" />
    </div>
</x-layout>
