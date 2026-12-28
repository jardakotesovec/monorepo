<?php

namespace App\Jats;

use App\Enums\DecisionType;
use App\Enums\IssueAccess;
use App\Enums\PublicationAccess;
use App\Enums\PublishingMode;
use App\Enums\UpdateType;
use App\Enums\VersionStage;
use App\Files\PublicFiles;
use App\Journal\PublishedJournal;
use App\Localization\Languages;
use App\Models\Affiliation;
use App\Models\Funder;
use App\Models\Galley;
use App\Oai\ArticleMetadata;
use App\Website\License;
use App\Xml\XmlBuilder;
use Carbon\CarbonInterface;

/** The metadata of an article in JATS 1.2, in the order that its DTD wants. */
final readonly class Front
{
    /** Besides those of ArticleMetadata. */
    public const array RELATIONS = [
        'section', 'contributors.roles', 'contributors.creditRoles', 'submission.funders', 'submission.decisions', 'galleys.submissionFile.genre',
    ];

    private HtmlContent $content;

    /** @param bool $withEmail of the corresponding author */
    public function __construct(private XmlBuilder $xml, private ArticleMetadata $metadata, private bool $withEmail = false)
    {
        $this->content = new HtmlContent($xml);
    }

    public function language(): string
    {
        return Languages::toBcp47($this->metadata->locale);
    }

    public function write(): void
    {
        $this->xml->group('front', [], function () {
            $this->writeJournal();
            $this->xml->group('article-meta', [], $this->article(...));
            $this->content->group('notes', $this->metadata->article->summary_of_changes->best($this->metadata->locale), ['notes-type' => 'update-notice']);
        });
    }

    public function writeJournal(): void
    {
        $this->xml->group('journal-meta', [], $this->journal(...));
    }

    private function journal(): void
    {
        $article = $this->metadata->article;
        $journal = $article->submission->journal;
        $names = $this->metadata->journalNames();
        $name = $this->metadata->journalName();
        $published = PublishedJournal::of($article, $journal);

        $this->xml->leaf('journal-id', $journal->path, ['journal-id-type' => 'ojs'])
            ->leaf('journal-id', $this->metadata->journalAbbreviation(), ['journal-id-type' => 'publisher'])
            ->group('journal-title-group', [], function () use ($names, $name) {
                $this->xml->leaf('journal-title', $name, ['xml:lang' => $this->bcp47(array_search($name, $names, true) ?: $this->metadata->locale)]);

                foreach (array_filter($names, fn (string $other) => $other !== $name) as $locale => $other) {
                    $this->xml->group('trans-title-group', ['xml:lang' => $this->bcp47($locale)], fn () => $this->xml->leaf('trans-title', $other));
                }

                $this->xml->leaf('abbrev-journal-title', $this->metadata->journalAbbreviation());
            });

        foreach (['electronic' => $published->onlineIssn, 'print' => $published->printIssn] as $format => $issn) {
            $this->xml->leaf('issn', $issn, ['publication-format' => $format]);
        }

        $this->xml->group('publisher', [], function () use ($article, $journal, $name) {
            $this->xml->leaf('publisher-name', array_first($this->metadata->publishers()) ?? $name);

            if (filled($article->publisher_location) || filled($journal->country) || filled($journal->publisher_url)) {
                $this->xml->mixed('publisher-loc', [], function () use ($article, $journal) {
                    $this->xml->text((string) $article->publisher_location);

                    foreach (array_filter(['country' => $journal->country, 'uri' => $journal->publisher_url]) as $element => $text) {
                        $this->xml->group($element, [], fn () => $this->xml->text($text));
                    }
                });
            }
        })->group('self-uri', ['xlink:href' => url($journal->path)]);
    }

    private function article(): void
    {
        $article = $this->metadata->article;
        $xml = $this->xml->leaf('article-id', $article->publisher_id ?: $article->submission_id, ['pub-id-type' => 'publisher-id'])
            ->leaf('article-id', $article->doi?->doi, ['pub-id-type' => 'doi'])
            ->leaf('article-id', $article->id, ['pub-id-type' => 'publisher-id', 'specific-use' => 'publication']);

        $this->version();

        if ($section = ArticleMetadata::plain($article->section?->title->best($this->metadata->locale))) {
            $xml->group('article-categories', [], fn () => $xml
                ->group('subj-group', ['subj-group-type' => 'heading', 'xml:lang' => $this->language()], fn () => $xml->leaf('subject', $section)));
        }

        $this->titles();
        new People($xml, $this->metadata, $this->withEmail)->write();
        $this->dates();
        $pages = $this->place();

        $article->galleys->filter(fn (Galley $galley) => $galley->isListed() && $galley->isSupplementary())
            ->each(fn (Galley $galley) => $xml->group('supplementary-material', [
                'mimetype' => $galley->submissionFile->file?->mimetype, 'xlink:href' => $galley->downloadUrl(), 'xlink:title' => $galley->label,
            ]));

        $this->history();
        $this->permissions();
        $this->addresses();
        $this->predecessor();
        $this->abstracts();
        $this->keywords();
        $this->funding();

        if ($pages !== null) {
            $xml->group('counts', [], fn () => $xml->group('page-count', ['count' => $pages]));
        }

        if ($cover = $article->issue?->cover($this->metadata->locale)) {
            $this->cover($cover);
        }
    }

    /** In the words of NISO, https://www.niso.org/publications/rp-8-2008-jav. */
    private function version(): void
    {
        $article = $this->metadata->article;

        if ($article->version_stage === null || $article->version_major === null) {
            return;
        }

        [$status, $stage] = match ($article->version_stage) {
            VersionStage::AuthorOriginal => ['Unreviewed Article', "Author's Original"],
            VersionStage::UnderReview => ['Article Under Review', 'Published Manuscript Under Review'],
            VersionStage::VersionOfRecord => ['Formally Published, Stable Article', 'Version of Record'],
        };
        $version = fn (string $kind, array $attributes) => $this->xml->group('article-version', [
            'vocab' => 'jav', 'vocab-identifier' => 'http://www.niso.org/schemas/jav/1.0/', 'content-type' => $kind, ...$attributes,
        ]);

        $this->xml->group('article-version-alternatives', [], function () use ($article, $version, $status, $stage) {
            $version('article-overall-status', ['vocab-term' => $status]);
            $version('article-lifecycle-stage', ['vocab-term' => $stage, 'article-version-type' => strtolower($article->version_stage->value)]);
            $version('semantic-version-number', ['designator' => "$article->version_major.".($article->version_minor ?? 0)]);
        });
    }

    private function titles(): void
    {
        $article = $this->metadata->article;
        $own = $article->title->bestLocale($this->metadata->locale);
        $title = fn (string $locale) => trim(e($article->prefix->in($locale) ?? '').' '.$article->title->in($locale));

        $this->xml->group('title-group', [], function () use ($article, $own, $title) {
            if ($own === null || HtmlContent::isEmpty($title($own))) {
                $this->xml->group('article-title', ['xml:lang' => $this->language()]);
            } else {
                $this->content->line('article-title', $title($own), ['xml:lang' => $this->bcp47($own)]);
                $this->content->line('subtitle', $article->subtitle->in($own), ['xml:lang' => $this->bcp47($own)]);
            }

            foreach (array_keys(array_filter($article->title->all(), filled(...))) as $locale) {
                if ($locale !== $own && ! HtmlContent::isEmpty($title($locale))) {
                    $this->xml->group('trans-title-group', ['xml:lang' => $this->bcp47($locale)], function () use ($article, $locale, $title) {
                        $this->content->line('trans-title', $title($locale));
                        $this->content->line('trans-subtitle', $article->subtitle->in($locale));
                    });
                }
            }
        });
    }

    private function dates(): void
    {
        $article = $this->metadata->article;
        $published = $article->date_published ?? $article->issue?->date_published;
        $year = ($article->issue?->show_year ? $article->issue->year : null) ?? $article->issue?->date_published->year ?? $published?->year;

        if ($published !== null) {
            $this->xml->group('pub-date', ['date-type' => 'pub', 'publication-format' => 'electronic', 'iso-8601-date' => $published->toDateString()], fn () => self::day($this->xml, $published));
        }

        if ($year !== null) {
            $this->xml->group('pub-date', ['date-type' => 'collection'], fn () => $this->xml->leaf('year', $year));
        }
    }

    public static function day(XmlBuilder $xml, CarbonInterface $date): void
    {
        $xml->leaf('day', $date->format('d'))->leaf('month', $date->format('m'))->leaf('year', $date->year);
    }

    /** Where in the issue it is. @return int|null how many pages it has */
    private function place(): ?int
    {
        $article = $this->metadata->article;
        $issue = $article->issue;

        if ($issue !== null) {
            $this->xml->leaf('volume', $issue->shownVolume(), ['seq' => (int) $article->seq + 1])
                ->leaf('issue', $issue->shownNumber())
                ->leaf('issue-id', $issue->id);

            foreach ($issue->show_title ? $issue->title->all() : [] as $locale => $title) {
                $this->xml->leaf('issue-title', $title, ['xml:lang' => $this->bcp47($locale)]);
            }
        }

        [$first, $last] = $article->pageRange() ?? [null, null];

        if ($first === null) {
            $this->xml->leaf('elocation-id', $article->article_number);

            return null;
        }

        $this->xml->leaf('fpage', $first)->leaf('lpage', $last);
        // With gaps between them nobody knows how many there are.
        $isOneRange = preg_match('/[,;]/', (string) $article->pages) !== 1;

        return $isOneRange && ctype_digit($first) && ctype_digit($last) && (int) $last >= (int) $first ? (int) $last - (int) $first + 1 : null;
    }

    private function history(): void
    {
        $submission = $this->metadata->article->submission;
        $received = $submission->date_submitted;

        if ($received === null) {
            return;
        }

        $accepted = $submission->decisions->where('decision', DecisionType::Accept)->max('date_decided');

        $this->xml->group('history', [], function () use ($received, $accepted) {
            foreach (array_filter(['received' => $received, 'accepted' => $accepted]) as $type => $date) {
                $this->xml->group('date', ['date-type' => $type, 'iso-8601-date' => $date->toDateString()], fn () => self::day($this->xml, $date));
            }
        });
    }

    private function permissions(): void
    {
        $article = $this->metadata->article;
        $holder = ArticleMetadata::plain($article->copyright_holder->best($this->metadata->locale));

        if ($holder === '' && blank($article->copyright_year) && blank($article->license_url)) {
            return;
        }

        $this->xml->group('permissions', [], function () use ($article, $holder) {
            $this->xml->leaf('copyright-statement', $this->metadata->copyright())
                ->leaf('copyright-year', $article->copyright_year)
                ->leaf('copyright-holder', $holder);

            if ($article->submission->journal->publishing_mode === PublishingMode::OpenAccess || $article->issue?->access_status === IssueAccess::Open || $article->access_status === PublicationAccess::Open) {
                $this->xml->group('ali:free_to_read', ['xmlns:ali' => 'http://www.niso.org/schemas/ali/1.0/']);
            }

            if (filled($article->license_url)) {
                $license = new License($article->license_url);
                $this->xml->group('license', ['xlink:href' => $article->license_url], function () use ($article, $license) {
                    $this->xml->leaf('ali:license_ref', $article->license_url, ['xmlns:ali' => 'http://www.niso.org/schemas/ali/1.0/']);
                    $this->content->line('license-p', $license->statement() ?? e($article->license_url));
                });
            }
        });
    }

    private function addresses(): void
    {
        if ($this->metadata->address() === null) {
            return;
        }

        $this->xml->group('self-uri', ['xlink:href' => $this->metadata->address()]);
        $this->metadata->article->galleys->filter(fn (Galley $galley) => $galley->isListed() && ! $galley->isSupplementary())->each(fn (Galley $galley) => $this->xml
            ->group('self-uri', [
                'content-type' => $galley->mimetype(),
                'xlink:href' => $this->metadata->galleyAddress($galley),
                'xlink:title' => $galley->label ?: null,
                'xml:lang' => filled($galley->locale) ? $this->bcp47($galley->locale) : null,
            ]));
    }

    private function predecessor(): void
    {
        $predecessor = $this->metadata->predecessor();

        if ($predecessor === null) {
            return;
        }

        $hasDoi = $this->metadata->hasOwnDoi($predecessor);
        $this->xml->group('related-article', [
            'related-article-type' => match ($this->metadata->article->update_type) {
                UpdateType::Addendum => 'addendum',
                UpdateType::Clarification, UpdateType::Correction, UpdateType::Corrigendum, UpdateType::Erratum => 'corrected-article',
                UpdateType::ExpressionOfConcern => 'expression-of-concern',
                UpdateType::PartialRetraction => 'partial-retraction',
                UpdateType::Retraction, UpdateType::Withdrawal, UpdateType::Removal => 'retracted-article',
                default => 'updated-article',
            },
            'id' => 'ra1',
            'ext-link-type' => $hasDoi ? 'doi' : 'uri',
            'xlink:href' => $hasDoi ? $predecessor->doi->doi : $this->metadata->addressOf($predecessor),
        ], fn () => $this->xml->text($predecessor->versionName()));
    }

    /** All in the language of the article before the translations. */
    private function abstracts(): void
    {
        $article = $this->metadata->article;
        $kinds = [];

        foreach ([[null, $article->abstract], ['plain-language-summary', $article->plain_language_summary]] as [$type, $texts]) {
            foreach (array_filter($texts->all(), fn (?string $html) => ! HtmlContent::isEmpty($html)) as $locale => $html) {
                $kinds[$locale === $this->metadata->locale ? 'abstract' : 'trans-abstract'][] = [$html, ['abstract-type' => $type, 'xml:lang' => $this->bcp47($locale)]];
            }
        }

        foreach (['abstract', 'trans-abstract'] as $element) {
            foreach ($kinds[$element] ?? [] as [$html, $attributes]) {
                $this->content->group($element, $html, $attributes);
            }
        }
    }

    private function keywords(): void
    {
        foreach (array_filter($this->metadata->terms('keywords')) as $locale => $terms) {
            $this->xml->group('kwd-group', ['xml:lang' => $this->bcp47($locale)], function () use ($locale, $terms) {
                $this->xml->leaf('title', __('common.keywords', locale: $locale));
                array_map(fn (string $term) => $this->xml->leaf('kwd', $term), $terms);
            });
        }
    }

    private function funding(): void
    {
        $funders = $this->metadata->article->submission->funders;
        $statements = array_filter($this->metadata->article->funding_statement->all(), fn (?string $html) => ! HtmlContent::isEmpty($html));

        if ($funders->isEmpty() && $statements === []) {
            return;
        }

        $this->xml->group('funding-group', [], function () use ($funders, $statements) {
            foreach ($funders as $funder) {
                $this->xml->group('award-group', [], function () use ($funder) {
                    $this->xml->group('funding-source', [], fn () => self::institution($this->xml, $funder, $this->metadata->locale));

                    foreach ($funder->grants as $grant) {
                        $this->xml->leaf('award-id', ($grant['grantDoi'] ?? null) ?: ($grant['grantNumber'] ?? null));
                    }
                });
            }

            foreach ($statements as $locale => $statement) {
                $this->content->line('funding-statement', $statement, ['xml:lang' => $this->bcp47($locale)]);
            }
        });
    }

    public static function institution(XmlBuilder $xml, Affiliation|Funder $organization, string $locale): void
    {
        $xml->group('institution-wrap', [], fn () => $xml
            ->leaf('institution-id', $organization->ror, ['institution-id-type' => 'ror'])
            ->leaf('institution', ArticleMetadata::plain($organization->displayName($locale)), ['content-type' => 'orgname']));
    }

    /** @param array<string, mixed> $cover as PublicFiles takes it */
    private function cover(array $cover): void
    {
        $address = app(PublicFiles::class)->url($this->metadata->article->submission->journal, $cover);
        $this->xml->group('custom-meta-group', [], fn () => $this->xml->group('custom-meta', [], fn () => $this->xml
            ->leaf('meta-name', 'issue-cover')
            ->group('meta-value', [], fn () => $this->xml->group('inline-graphic', ['xlink:href' => $address]))));
    }

    private function bcp47(string $locale): string
    {
        return Languages::toBcp47($locale);
    }
}
