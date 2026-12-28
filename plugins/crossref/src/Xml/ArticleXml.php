<?php

namespace Crossref\Xml;

use App\Dois\DoiAddress;
use App\Dois\DoiInventory;
use App\Dois\DoiSettings;
use App\Enums\DataIdentifierType;
use App\Enums\DataRelationship;
use App\Localization\Languages;
use App\Models\DataCitation;
use App\Models\Doi;
use App\Models\Funder;
use App\Models\Galley;
use App\Models\Publication;
use App\Models\Submission;
use App\Xml\Markup;
use App\Xml\XmlBuilder;
use Crossref\Account;
use Illuminate\Support\Collection;
use Locale;

/** The records of an article: one for each DOI of its versions, made from the newest version that has it. */
final readonly class ArticleXml
{
    public const array RELATIONS = [
        ...DoiInventory::RELATIONS, 'journal', 'funders',
        'publications.issue.doi', 'publications.contributors.affiliations', 'publications.contributors.roles',
        'publications.contributors.creditRoles', 'publications.galleys.submissionFile.file', 'publications.galleys.submissionFile.genre',
        'publications.citations', 'publications.dataCitations',
        'reviewAssignments.reviewer', 'reviewAssignments.recommendation',
    ];

    /** Crossref takes no more. */
    private const int MAX_TITLES = 20;

    private JournalXml $journal;

    private DoiAddress $address;

    public function __construct(private Submission $submission, private Account $account, private XmlBuilder $xml)
    {
        $this->journal = new JournalXml($submission->journal, $xml);
        $this->address = new DoiAddress($submission->journal);
    }

    /** @param Collection<int, Doi>|null $only these of its DOIs, or all */
    public function write(?Collection $only = null): void
    {
        $versions = new DoiInventory(new DoiSettings($this->submission->journal))->publishedVersions($this->submission);

        foreach ($versions as $position => $version) {
            if ($only === null || $only->contains('doi_id', $version->doi_id)) {
                $this->record($version, array_slice($versions, $position + 1));
            }
        }
    }

    /** @param list<Publication> $earlier versions with DOIs of their own, the newest first */
    private function record(Publication $article, array $earlier): void
    {
        $this->xml->group('journal', [], function () use ($article, $earlier) {
            $this->journal->metadata($article);
            $this->journal->issue($article->issue);
            $this->xml->group('journal_article', [
                'publication_type' => 'full_text', 'language' => Locale::getPrimaryLanguage($this->submission->locale),
            ], fn () => $this->article($article, $earlier));
        });
    }

    /** @param list<Publication> $earlier */
    private function article(Publication $article, array $earlier): void
    {
        $this->titles($article);
        new ContributorsXml($this->xml, $this->submission->locale)->ofArticle($article->contributors);

        foreach ($article->abstract->all() as $language => $abstract) {
            $abstract = Markup::of((string) $abstract);

            if (! $abstract->isEmpty()) {
                $this->xml->group('jats:abstract', ['xml:lang' => Languages::toBcp47($language)], fn () => $abstract->writeJats($this->xml));
            }
        }

        if ($article->date_published !== null) {
            $this->journal->date('publication_date', $article->date_published);
        }

        $this->pages((string) $article->pages);

        if (filled($article->article_number)) {
            $this->xml->group('publisher_item', [], fn () => $this->xml->leaf('item_number', $article->article_number, ['item_number_type' => 'article_number']));
        }

        $crossmark = new CrossmarkXml($this->submission, $this->account, $this->xml);

        if ($crossmark->isUsed()) {
            $crossmark->write($article, $earlier, fn () => $this->fundersAndLicence($article));
        } else {
            $this->fundersAndLicence($article);
        }

        $this->relations($article, $earlier);
        $this->journal->doi($article->doi, $this->address->ofArticle($article), fn () => $this->fullTexts($article));
        new ReferencesXml($this->xml)->write($article->citations);
        $this->components($article);
    }

    /** That of the submission first, then as many others as Crossref takes. */
    private function titles(Publication $article): void
    {
        $languages = array_keys(array_filter($article->title->all(), filled(...)));
        usort($languages, fn (string $a, string $b) => ($b === $this->submission->locale) <=> ($a === $this->submission->locale));

        foreach (array_slice($languages, 0, self::MAX_TITLES) as $language) {
            $this->xml->group('titles', [], function () use ($article, $language) {
                Markup::of(e((string) $article->prefix->in($language)).' '.$article->title->in($language))->writeInline($this->xml, 'title');
                Markup::of((string) $article->subtitle->in($language))->writeInline($this->xml, 'subtitle');
            });
        }
    }

    /** The first range by its ends, others as they are. Crossref accepts no punctuation in the number of a page. */
    private function pages(string $pages): void
    {
        $ranges = preg_split('/\s*[,;]\s*/', preg_replace('/^\s*pp?\.?\s*(?=\d)/i', '', trim($pages)), flags: PREG_SPLIT_NO_EMPTY);
        [$first, $last] = [...preg_split('/\s*[-–—]\s*/u', $ranges[0] ?? ''), ''];

        if (! preg_match('/^[[:alnum:]]+$/D', $first) || ! preg_match('/^[[:alnum:]]*$/D', $last)) {
            return;
        }

        $this->xml->group('pages', [], fn () => $this->xml
            ->leaf('first_page', $first)
            ->leaf('last_page', $last)
            ->leaf('other_pages', implode(',', array_slice($ranges, 1))));
    }

    private function fundersAndLicence(Publication $article): void
    {
        $funders = $this->submission->funders->filter(fn (Funder $funder) => filled($funder->displayName($this->submission->locale)) || $funder->grants !== []);

        if ($funders->isNotEmpty()) {
            $this->xml->group('fr:program', ['name' => 'fundref'], fn () => $funders->each($this->funder(...)));
        }

        if (filled($article->license_url)) {
            $this->xml->group('ai:program', ['name' => 'AccessIndicators'], fn () => $this->xml->leaf('ai:license_ref', $article->license_url));
        }
    }

    private function funder(Funder $funder): void
    {
        $assertion = fn (string $name, string $text, ?string $inside = null, ?string $insideName = null) => $this->xml->mixed(
            'fr:assertion',
            ['name' => $name],
            function () use ($text, $inside, $insideName) {
                $this->xml->text($text);

                if (filled($inside)) {
                    $this->xml->group('fr:assertion', ['name' => $insideName], fn () => $this->xml->text($inside));
                }
            },
        );

        $this->xml->group('fr:assertion', ['name' => 'fundgroup'], function () use ($funder, $assertion) {
            $name = $funder->displayName($this->submission->locale);

            if ($name !== '') {
                $assertion('funder_name', $name, $funder->ror, 'ror');
            }

            foreach ($funder->grants as $grant) {
                $number = $grant['grantNumber'] ?? null;

                if (filled($grant['grantDoi'] ?? null)) {
                    $assertion('grant_doi', $grant['grantDoi'], $number, 'award_number');
                } elseif (filled($number)) {
                    $assertion('award_number', $number);
                }
            }
        });
    }

    /**
     * To the earlier versions and to data.
     *
     * @param  list<Publication>  $earlier
     */
    private function relations(Publication $article, array $earlier): void
    {
        $data = $article->dataCitations->filter(fn (DataCitation $citation) => filled($citation->identifier) || filled($citation->url));

        if ($earlier === [] && $data->isEmpty()) {
            return;
        }

        $this->xml->group('rel:program', [], function () use ($earlier, $data) {
            foreach (array_reverse($earlier) as $version) {
                $this->xml->group('rel:related_item', [], fn () => $this->xml->leaf('rel:intra_work_relation', $version->doi->doi, [
                    'relationship-type' => 'isVersionOf', 'identifier-type' => 'doi',
                ]));
            }

            foreach ($data as $citation) {
                $isIdentified = filled($citation->identifier) && $citation->identifier_type !== null;
                $this->xml->group('rel:related_item', [], fn () => $this->xml
                    ->leaf('rel:description', $citation->title)
                    ->leaf('rel:inter_work_relation', $isIdentified ? $citation->identifier : $citation->url ?? $citation->identifier, [
                        // As JATS4R recommends, https://jats4r.niso.org/data-citations
                        'relationship-type' => $citation->relationship_type === DataRelationship::Generated ? 'isSupplementedBy' : 'references',
                        'identifier-type' => strtolower(($isIdentified ? $citation->identifier_type : DataIdentifierType::Uri)->value),
                    ]));
            }
        });
    }

    /** Where Similarity Check and text mining find the article. */
    private function fullTexts(Publication $article): void
    {
        $galleys = $article->galleys->filter(fn (Galley $galley) => $galley->isListed() && ! $galley->isSupplementary());
        $files = $galleys->reject->isRemote();
        $pdfs = $files->filter(fn (Galley $galley) => $this->type($galley) === 'application/pdf');
        $pdf = $pdfs->firstWhere('locale', $this->submission->locale) ?? $pdfs->first();
        $forCheck = $pdf === null ? $files : collect([$pdf]);

        if ($forCheck->isEmpty()) {
            $this->xml->group('collection', ['property' => 'crawler-based']);
        }

        foreach ($forCheck as $galley) {
            $this->xml->group('collection', ['property' => 'crawler-based'], fn () => $this->xml
                ->group('item', ['crawler' => 'iParadigms'], fn () => $this->xml->leaf('resource', $this->address->ofFile($article, $galley))));
        }

        $isText = fn (Galley $galley) => ! preg_match('~^(?:audio|video)/~', (string) $this->type($galley));

        if ($files->contains($isText)) {
            $this->xml->group('collection', ['property' => 'text-mining'], function () use ($article, $files, $galleys, $isText) {
                foreach ($files->filter($isText)->concat($galleys->filter->isRemote()) as $galley) {
                    $this->xml->group('item', [], fn () => $this->xml->leaf('resource', $this->address->ofFile($article, $galley), ['mime_type' => $this->type($galley)]));
                }
            });
        }
    }

    /** Supplementary files that have a DOI. */
    private function components(Publication $article): void
    {
        $components = $article->galleys->filter(fn (Galley $galley) => $galley->isSupplementary() && $galley->doi !== null);

        if ($components->isEmpty()) {
            return;
        }

        $this->xml->group('component_list', [], function () use ($article, $components) {
            foreach ($components as $galley) {
                $this->xml->group('component', ['parent_relation' => 'isPartOf'], function () use ($article, $galley) {
                    $name = $galley->submissionFile->name->best($galley->locale);

                    if (filled($name)) {
                        $this->xml->group('titles', [], fn () => $this->xml->leaf('title', $name));
                    }

                    $this->journal->doi($galley->doi, $this->address->ofFile($article, $galley));
                });
            }
        });
    }

    /** Null for a galley on another site. */
    private function type(Galley $galley): ?string
    {
        return $galley->isRemote() ? null : $galley->submissionFile?->file?->mimetype;
    }
}
