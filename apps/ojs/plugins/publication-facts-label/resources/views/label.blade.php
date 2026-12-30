@use('PublicationFacts\Label')
@php($text = fn (string $name, array $values = []) => __("plugins.generic.pfl.label.$name", $values))
@php($percent = fn (?string $number) => $number === null ? '—' : __('plugins.generic.pfl.percentage', ['num' => $number]))
<details class="publication-facts">
    <summary class="publication-facts-title">{{ $text('publicationFacts') }}</summary>
    <div class="publication-facts-label">
        <table class="publication-facts-table">
            <thead>
                <tr>
                    <th scope="col"><span class="sr-only">{{ $text('metric') }}</span></th>
                    <th scope="col">{{ $text('thisArticle') }}</th>
                    <th scope="col">{{ $text('otherArticles') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr class="publication-facts-main">
                    <th scope="row">{{ $text('peerReviewers') }}</th>
                    <td>{{ $reviewers }}</td>
                    <td>{{ $others['reviewers'] ?? '—' }}</td>
                </tr>
            </tbody>
            <tbody>
                <tr class="publication-facts-main">
                    <th scope="rowgroup" colspan="3">{{ $text('authorStatements') }}</th>
                </tr>
                @foreach ($statements as $statement)
                    <tr>
                        <th scope="row">{{ $text($statement['label']) }}</th>
                        <td>
                            @if ($statement['url'])
                                <a class="publication-facts-link" href="{{ $statement['url'] }}">{{ $text($statement['answer']) }}</a>
                            @else
                                {{ $text($statement['answer']) }}
                            @endif
                        </td>
                        <td>{{ $percent($others[$statement['label']] ?? null) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <table class="publication-facts-table">
            <thead>
                <tr>
                    <th scope="col"><span class="sr-only">{{ $text('metric') }}</span></th>
                    <th scope="col">{{ $text('forThisJournal') }}</th>
                    <th scope="col">{{ $text('otherJournals') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr class="publication-facts-main">
                    <th scope="row">{{ $text('articlesAccepted') }}</th>
                    <td>{{ $percent((string) $acceptance) }}</td>
                    <td>{{ $percent($others['acceptance'] ?? null) }}</td>
                </tr>
                <tr>
                    <th scope="row">{{ $text('daysToPublication') }}</th>
                    <td>{{ $days ?? $text('notAvailable') }}</td>
                    <td>{{ $others['days'] ?? '—' }}</td>
                </tr>
            </tbody>
        </table>
        <dl class="publication-facts-list">
            <div>
                <dt>{{ $text('indexedIn') }}</dt>
                @forelse ($indexes as $index)
                    <dd><a class="publication-facts-link" href="{{ $index['url'] }}" title="{{ $index['title'] }}">{{ $index['name'] }}</a></dd>
                @empty
                    <dd>—</dd>
                @endforelse
            </div>
            @foreach (['academicSociety' => $society, 'publisher' => $publisher] as $label => $organization)
                @if (filled($organization['name']))
                    <div>
                        <dt>{{ $text($label) }}</dt>
                        <dd>
                            @if (filled($organization['url']))
                                <a class="publication-facts-link" href="{{ $organization['url'] }}">{{ $organization['name'] }}</a>
                            @else
                                {{ $organization['name'] }}
                            @endif
                        </dd>
                    </div>
                @endif
            @endforeach
        </dl>
        <p class="publication-facts-editors">{!! $text('editorAndBoard', ['url' => e($editors)]) !!}</p>
        <p class="publication-facts-more"><a class="publication-facts-link" href="{{ Label::INFORMATION }}">{{ $text('informationIcon') }}</a></p>
    </div>
</details>
