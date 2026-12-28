<?php

namespace App\Oai\Formats;

use App\Enums\VersionStage;
use App\Extensions\Contracts\OaiFormat;
use App\Localization\Languages;
use App\Models\Galley;
use App\Models\Publication;
use App\Oai\ArticleMetadata;
use App\Xml\XmlBuilder;

/** Simple Dublin Core, which every repository offers. */
final class DublinCore implements OaiFormat
{
    public function prefix(): string
    {
        return 'oai_dc';
    }

    public function schema(): string
    {
        return 'http://www.openarchives.org/OAI/2.0/oai_dc.xsd';
    }

    public function namespace(): string
    {
        return 'http://www.openarchives.org/OAI/2.0/oai_dc/';
    }

    public function relations(): array
    {
        return ArticleMetadata::RELATIONS;
    }

    public function supports(Publication $article): bool
    {
        return true;
    }

    public function write(XmlBuilder $xml, Publication $article): void
    {
        $xml->group('oai_dc:dc', [
            'xmlns:oai_dc' => $this->namespace(),
            'xmlns:dc' => 'http://purl.org/dc/elements/1.1/',
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation' => "{$this->namespace()} {$this->schema()}",
        ], function () use ($xml, $article) {
            foreach ($this->elements(new ArticleMetadata($article), $article) as [$name, $value, $locale]) {
                $xml->leaf("dc:$name", $value, ['xml:lang' => $locale === null ? null : Languages::toBcp47($locale)]);
            }
        });
    }

    /** @return iterable<array{string, string|null, string|null}> name, value and its language */
    private function elements(ArticleMetadata $metadata, Publication $article): iterable
    {
        $hasDois = $article->submission->journal->enable_dois;

        yield from $this->localized('title', $metadata->titles());

        foreach ($article->contributors as $contributor) {
            yield from $this->localized('creator', $metadata->names($contributor));
        }

        yield from $this->localized('subject', $metadata->terms('keywords'));
        yield from $this->localized('subject', $metadata->terms('subjects'));
        yield from $this->localized('description', $metadata->abstracts());
        yield from $this->localized('publisher', $metadata->publishers());
        yield from $this->localized('contributor', $metadata->terms('supporting_agencies'));
        yield ['date', ($article->date_published ?? $article->issue?->date_published)?->toDateString(), null];
        // The vocabulary of OpenAIRE and its predecessor DRIVER.
        yield ['type', 'info:eu-repo/semantics/article', null];
        yield from $this->localized('type', $metadata->types());
        yield from $this->localized('type', $metadata->texts($article->type));
        yield ['type', 'info:eu-repo/semantics/'.match ($article->version_stage) {
            VersionStage::AuthorOriginal, VersionStage::UnderReview => 'submittedVersion',
            VersionStage::VersionOfRecord, null => 'publishedVersion',
        }, null];

        foreach ($metadata->formats() as $format) {
            yield ['format', $format, null];
        }

        yield ['identifier', $metadata->address(), null];
        yield ['identifier', $hasDois ? $article->doi?->doi : null, null];

        foreach ($metadata->journalNames() as $locale => $name) {
            yield ['source', implode('; ', array_filter([$name, $metadata->issue($locale), $metadata->pages()])), $locale];
        }

        foreach ($metadata->issns() as $issn) {
            yield ['source', $issn, null];
        }

        yield ['source', $hasDois ? $article->issue?->doi?->doi : null, null];

        foreach ($article->galleys->toBase()->map(fn (Galley $galley) => $galley->locale)->push($metadata->locale)->filter()->unique() as $locale) {
            yield ['language', Languages::toBcp47($locale), null];
        }

        foreach ($article->galleys as $galley) {
            yield ['relation', $metadata->galleyAddress($galley), null];
            yield ['relation', $hasDois ? $galley->doi?->doi : null, null];
        }

        if ($predecessor = $metadata->predecessor()) {
            yield ['relation', $metadata->addressOf($predecessor), null];
        }

        yield from $this->localized('coverage', $metadata->texts($article->coverage));
        yield ['rights', $metadata->copyright(), $metadata->locale];
        yield ['rights', $article->license_url, null];
    }

    /**
     * @param  array<string, string|list<string>>  $values  by language
     * @return iterable<array{string, string, string}>
     */
    private function localized(string $name, array $values): iterable
    {
        foreach ($values as $locale => $texts) {
            foreach ((array) $texts as $text) {
                yield [$name, $text, $locale];
            }
        }
    }
}
