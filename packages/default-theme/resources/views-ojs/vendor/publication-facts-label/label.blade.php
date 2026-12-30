{{-- The label as 3.6 draws it: a button, and below it the black frame of the labels on food. --}}
@use('PublicationFacts\Label')
@php
    $text = fn (string $name, array $values = []) => __("plugins.generic.pfl.label.$name", $values);
    $percent = fn (?string $number) => $number === null ? '—' : __('plugins.generic.pfl.percentage', ['num' => $number]);
    // Where the page has what the label says "Yes" to.
    $places = ['dataAvailability' => '#data-availability-statement', 'externalFunding' => '#funding-data', 'competingInterests' => '#competing-interests'];
@endphp

<section class="item pflPlugin">
    <details class="pfl">
        <summary class="pfl-dropdown"><span class="pfl-button-text">{{ $text('publicationFacts') }}</span><x-icons.triangle /></summary>
        <div class="pfl-container">
            <h2 class="pfl-title">{{ $text('publicationFacts') }}</h2>

            <div role="table">
                <div role="row" class="pfl-header-row">
                    <div role="columnheader" class="pkp_screen_reader">{{ $text('metric') }}</div>
                    <div role="columnheader" class="pfl-this-cell">{{ $text('thisArticle') }}</div>
                    <div role="columnheader" class="pfl-other-cell">{{ $text('otherArticles') }}</div>
                </div>
                <div role="row" class="pfl-body-row">
                    <div role="rowheader" class="pfl-bold">{{ $text('peerReviewers') }}&nbsp;</div>
                    <div role="cell" class="pfl-this-cell pfl-bold">{{ $reviewers }}</div>
                    <div role="cell" class="pfl-other-cell">{{ $others['reviewers'] ?? '—' }}</div>
                </div>
            </div>

            <h3 class="pfl-body-row"><span class="pfl-this-cell pfl-bold">{{ $text('authorStatements') }}</span></h3>
            <div role="table">
                <div role="row" class="pkp_screen_reader">
                    <div role="columnheader">{{ $text('authorStatements') }}</div>
                    <div role="columnheader">{{ $text('thisArticle') }}</div>
                    <div role="columnheader">{{ $text('otherArticles') }}</div>
                </div>
                @foreach ($statements as $statement)
                    @php($url = $statement['answer'] === 'yes' ? $places[$statement['label']] : $statement['url'])
                    <div role="row" class="pfl-body-row">
                        <div role="rowheader" class="pfl-indent">{{ $text($statement['label']) }}&nbsp;</div>
                        <div role="cell" class="pfl-this-cell">
                            @if ($url)
                                <a href="{{ $url }}">{{ $text($statement['answer']) }}</a>
                            @else
                                {{ $text($statement['answer']) }}
                            @endif
                        </div>
                        <div role="cell" class="pfl-other-cell">{{ $percent($others[$statement['label']] ?? null) }}</div>
                    </div>
                @endforeach
            </div>

            <div role="table">
                <div role="row" class="pfl-header-row">
                    <div role="columnheader" class="pkp_screen_reader">{{ $text('metric') }}</div>
                    <div role="columnheader" class="pfl-this-cell">{{ $text('forThisJournal') }}</div>
                    <div role="columnheader" class="pfl-other-cell">{{ $text('otherJournals') }}</div>
                </div>
                <div role="row" class="pfl-body-row">
                    <div role="rowheader" class="pfl-bold">{{ $text('articlesAccepted') }}&nbsp;</div>
                    <div role="cell" class="pfl-this-cell pfl-bold">{{ $percent((string) $acceptance) }}</div>
                    <div role="cell" class="pfl-other-cell">{{ $percent($others['acceptance'] ?? null) }}</div>
                </div>
                <div role="row" class="pfl-body-row">
                    <div role="rowheader" class="pfl-indent">{{ $text('daysToPublication') }}&nbsp;</div>
                    <div role="cell" class="pfl-this-cell">{{ $days ?? $text('notAvailable') }}</div>
                    <div role="cell" class="pfl-other-cell">{{ $others['days'] ?? '—' }}</div>
                </div>
            </div>

            <div class="pfl-body-row">
                <h3 class="pfl-bold" id="pfl-indexed-in">{{ $text('indexedIn') }}</h3>
                <ul class="pfl-list-item" aria-labelledby="pfl-indexed-in" role="list">
                    @forelse ($indexes as $index)
                        <li><a href="{{ $index['url'] }}" title="{{ $index['title'] }}">{{ $index['name'] }}</a></li>
                    @empty
                        <li>—</li>
                    @endforelse
                </ul>
            </div>
            <p class="pfl-body-row pfl-editors">{!! $text('editorAndBoard', ['url' => e($editors)]) !!}</p>

            <dl>
                @foreach (['academicSociety' => $society, 'publisher' => $publisher] as $label => $organization)
                    @if (filled($organization['name']))
                        <div class="pfl-body-row">
                            <dt class="pfl-indent">{{ $text($label) }}&nbsp;</dt>
                            <dd class="pfl-list-item">
                                @if (filled($organization['url']))
                                    <a href="{{ $organization['url'] }}">{{ $organization['name'] }}</a>
                                @else
                                    {{ $organization['name'] }}
                                @endif
                            </dd>
                        </div>
                    @endif
                @endforeach
            </dl>

            <p class="pfl-footer">{{ $text('informationFooter') }} <a href="{{ Label::INFORMATION }}"><x-icons.information :title="$text('informationIcon')" /></a></p>
        </div>
    </details>
</section>
