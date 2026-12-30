<?php

namespace App\Oai;

use App\Models\PublicationFormat;
use App\Onix\CodeList;
use App\Onix\CodeLists;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Oai\DublinCoreFormat;
use Pkp\Core\Oai\OaiRecord;
use Pkp\Core\Publications\WorkMetadata;

/** What Dublin Core says of a book: it is about one of its formats, and leads to the files. */
final class DublinCore extends DublinCoreFormat
{
    public function __construct(private readonly CodeLists $codes, private readonly PublicIdentifiers $identifiers) {}

    public function relations(): array
    {
        return [
            ...array_map(fn (string $relation) => "publication.$relation", WorkMetadata::relations()),
            'doi', 'files', 'identificationCodes', 'salesRights',
        ];
    }

    protected function elements(OaiRecord $record, WorkMetadata $metadata): iterable
    {
        $book = $record->work();
        /** @var PublicationFormat $format */
        $format = $record->item();
        $press = $book->submission->context;
        $hasDois = $press->enable_dois;

        yield from $this->localized('title', $metadata->titles());

        foreach ($book->contributors as $contributor) {
            yield from $this->localized('creator', $metadata->names($contributor));
        }

        yield from $this->localized('subject', $metadata->terms('keywords'));
        yield from $this->localized('subject', $metadata->terms('subjects'));
        yield from $this->localized('description', $metadata->abstracts());
        yield from $this->localized('publisher', $metadata->publishers());
        yield from $this->localized('contributor', $metadata->terms('supporting_agencies'));
        yield ['date', $book->date_published?->toDateString(), null];
        yield ['type', __('rt.metadata.pkp.dctype', locale: $metadata->locale), $metadata->locale];
        yield from $this->localized('type', $metadata->texts($book->type));
        yield ['format', $this->nameOf(CodeList::ProductForms, $format->entry_key), null];

        yield ['identifier', $metadata->address(), null];
        yield ['identifier', $hasDois ? $format->doi?->doi : null, null];

        foreach ($this->identifiers->of($format, $press) as $identifier) {
            yield ['identifier', $identifier->value, null];
        }

        foreach ($format->identificationCodes as $code) {
            yield ['identifier', $code->value, null];
        }

        foreach ($metadata->contextNames() as $locale => $name) {
            yield ['source', implode('; ', array_filter([$name, $book->pages])), $locale];
        }

        yield ['language', Languages::toIso3($metadata->locale), null];
        yield ['relation', $hasDois ? $book->doi?->doi : null, null];

        foreach ($this->identifiers->of($book, $press) as $identifier) {
            yield ['relation', $identifier->value, null];
        }

        if ($predecessor = $metadata->predecessor()) {
            yield ['relation', $metadata->addressOf($predecessor), null];
        }

        if ($metadata->address() !== null) {
            foreach ($format->files as $file) {
                yield ['relation', $format->setRelation('publication', $book)->downloadUrl($file), null];
            }
        }

        yield from $this->localized('coverage', $metadata->texts($book->coverage));

        foreach ($format->salesRights as $right) {
            yield ['rights', $this->nameOf(CodeList::SalesRightsTypes, $right->type), 'en'];
        }
    }

    /** What a code of ONIX means, in English, e.g. "Paperback / softback (BC)". */
    private function nameOf(CodeList $list, ?string $code): ?string
    {
        $name = $this->codes->name($list, $code, 'en');

        return $name === null ? null : "$name ($code)";
    }
}
