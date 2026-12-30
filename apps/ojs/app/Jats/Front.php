<?php

namespace App\Jats;

use App\Enums\IssueAccess;
use App\Enums\PublicationAccess;
use Carbon\CarbonInterface;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\UpdateType;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Funder;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Website\License;
use Pkp\Core\Xml\XmlBuilder;
use Pkp\Galleys\Galley;
use Pkp\ReviewExport\JournalMeta;

/** The metadata of an article in JATS 1.2, in the order that its DTD wants. */
final readonly class Front
{
    /** Besides those of WorkMetadata. */
    public const array RELATIONS = [
        'section', 'contributors.roles', 'contributors.creditRoles', 'submission.funders', 'submission.decisions', 'galleys.submissionFile.genre',
    ];

    private HtmlContent $content;

    /** @param bool $withEmail of the corresponding author */
    public function __construct(private XmlBuilder $xml, private WorkMetadata $metadata, private bool $withEmail = false)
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
            new JournalMeta($this->xml, $this->metadata)->write();
            $this->xml->group('article-meta', [], $this->article(...));
            $this->content->group('notes', $this->metadata->work->summary_of_changes->best($this->metadata->locale), ['notes-type' => 'update-notice']);
        });
    }

    private function article(): void
    {
        $article = $this->metadata->work;
        $xml = $this->xml->leaf('article-id', $article->publisher_id ?: $article->submission_id, ['pub-id-type' => 'publisher-id'])
            ->leaf('article-id', $article->doi?->doi, ['pub-id-type' => 'doi'])
            ->leaf('article-id', $article->id, ['pub-id-type' => 'publisher-id', 'specific-use' => 'publication']);

        $this->version();

        if ($section = WorkMetadata::plain($article->section?->title->best($this->metadata->locale))) {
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
        $article = $this->metadata->work;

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
        $article = $this->metadata->work;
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
        $article = $this->metadata->work;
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
        $article = $this->metadata->work;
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
        $submission = $this->metadata->work->submission;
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
        $article = $this->metadata->work;
        $holder = WorkMetadata::plain($article->copyright_holder->best($this->metadata->locale));

        if ($holder === '' && blank($article->copyright_year) && blank($article->license_url)) {
            return;
        }

        $this->xml->group('permissions', [], function () use ($article, $holder) {
            $this->xml->leaf('copyright-statement', $this->metadata->copyright())
                ->leaf('copyright-year', $article->copyright_year)
                ->leaf('copyright-holder', $holder);

            if ($article->submission->context->publishing_mode === PublishingMode::OpenAccess || $article->issue?->access_status === IssueAccess::Open || PublicationAccess::of($article) === PublicationAccess::Open) {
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
        $this->metadata->work->galleys->filter(fn (Galley $galley) => $galley->isListed() && ! $galley->isSupplementary())->each(fn (Galley $galley) => $this->xml
            ->group('self-uri', [
                'content-type' => $galley->mimetype(),
                'xlink:href' => $this->metadata->address($galley->urlId()),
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
            'related-article-type' => match ($this->metadata->work->update_type) {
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
        $article = $this->metadata->work;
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
        $funders = $this->metadata->work->submission->funders;
        $statements = array_filter($this->metadata->work->funding_statement->all(), fn (?string $html) => ! HtmlContent::isEmpty($html));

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
            ->leaf('institution', WorkMetadata::plain($organization->displayName($locale)), ['content-type' => 'orgname']));
    }

    /** @param array<string, mixed> $cover as PublicFiles takes it */
    private function cover(array $cover): void
    {
        $address = app(PublicFiles::class)->url($this->metadata->work->submission->context, $cover);
        $this->xml->group('custom-meta-group', [], fn () => $this->xml->group('custom-meta', [], fn () => $this->xml
            ->leaf('meta-name', 'issue-cover')
            ->group('meta-value', [], fn () => $this->xml->group('inline-graphic', ['xlink:href' => $address]))));
    }

    private function bcp47(string $locale): string
    {
        return Languages::toBcp47($locale);
    }
}
