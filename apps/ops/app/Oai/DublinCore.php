<?php

namespace App\Oai;

use Pkp\Core\Localization\Languages;
use Pkp\Core\Oai\DublinCoreFormat;
use Pkp\Core\Oai\OaiRecord;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Galleys\Galley;

/** What Dublin Core says of a preprint. */
final class DublinCore extends DublinCoreFormat
{
    public function relations(): array
    {
        return [...WorkMetadata::relations(), 'galleys.doi'];
    }

    protected function elements(OaiRecord $record, WorkMetadata $metadata): iterable
    {
        $preprint = $record->work();
        $hasDois = $preprint->submission->context->enable_dois;
        $galleys = $preprint->galleys->toBase();

        yield from $this->localized('title', $metadata->titles());

        foreach ($preprint->contributors as $contributor) {
            yield from $this->localized('creator', $metadata->names($contributor));
        }

        yield from $this->localized('subject', $metadata->terms('keywords'));
        yield from $this->localized('subject', $metadata->terms('subjects'));
        yield from $this->localized('description', $metadata->abstracts());
        // The server, also if an institution stands behind it.
        yield from $this->localized('publisher', $metadata->contextNames());
        yield from $this->localized('contributor', $metadata->terms('supporting_agencies'));
        yield ['date', $preprint->date_published?->toDateString(), null];
        // The vocabulary of OpenAIRE and its predecessor DRIVER.
        yield ['type', 'info:eu-repo/semantics/preprint', null];
        yield ['type', 'info:eu-repo/semantics/draft', null];

        foreach ($metadata->formats() as $format) {
            yield ['format', $format, null];
        }

        yield ['identifier', $metadata->address(), null];
        yield ['identifier', $hasDois ? $preprint->doi?->doi : null, null];

        foreach ($galleys->map(fn (Galley $galley) => $galley->locale)->push($metadata->locale)->filter()->unique() as $locale) {
            yield ['language', Languages::toBcp47($locale), null];
        }

        foreach ($galleys as $galley) {
            yield ['relation', $metadata->address($galley->urlId()), null];
            yield ['relation', $hasDois ? $galley->doi?->doi : null, null];
        }

        if ($predecessor = $metadata->predecessor()) {
            yield ['relation', $metadata->addressOf($predecessor), null];
        }

        yield from $this->localized('coverage', $metadata->texts($preprint->coverage));
        yield ['rights', $metadata->copyright(), $metadata->locale];
        yield ['rights', $preprint->license_url, null];
    }
}
