<?php

namespace App\Oai\Formats;

use App\Publications\ArticleFacts;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Oai\DublinCoreFormat;
use Pkp\Core\Oai\OaiRecord;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Galleys\Galley;

/** What Dublin Core says of an article. */
final class DublinCore extends DublinCoreFormat
{
    public function relations(): array
    {
        return [...WorkMetadata::relations(), 'section', 'galleys.doi'];
    }

    protected function elements(OaiRecord $record, WorkMetadata $metadata): iterable
    {
        $article = $record->work();
        $hasDois = $article->submission->context->enable_dois;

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
        yield from $this->localized('type', ArticleFacts::types($metadata));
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

        foreach ($metadata->contextNames() as $locale => $name) {
            yield ['source', implode('; ', array_filter([$name, $article->issue?->identification($locale), $article->pages ?: $article->article_number])), $locale];
        }

        foreach ($metadata->issns() as $issn) {
            yield ['source', $issn, null];
        }

        yield ['source', $hasDois ? $article->issue?->doi?->doi : null, null];

        foreach ($article->galleys->toBase()->map(fn (Galley $galley) => $galley->locale)->push($metadata->locale)->filter()->unique() as $locale) {
            yield ['language', Languages::toBcp47($locale), null];
        }

        foreach ($article->galleys as $galley) {
            yield ['relation', $metadata->address($galley->urlId()), null];
            yield ['relation', $hasDois ? $galley->doi?->doi : null, null];
        }

        if ($predecessor = $metadata->predecessor()) {
            yield ['relation', $metadata->addressOf($predecessor), null];
        }

        yield from $this->localized('coverage', $metadata->texts($article->coverage));
        yield ['rights', $metadata->copyright(), $metadata->locale];
        yield ['rights', $article->license_url, null];
    }
}
