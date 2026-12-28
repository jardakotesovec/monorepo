<?php

namespace NativeXml\Import;

use App\Dois\DoiAssigner;
use App\Identifiers\PublicIdentifiers;
use App\ImportExport\Xml\Element;
use App\Models\Doi;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\SubmissionFile;

/**
 * Takes the identifiers of something out of the file.
 *
 * A DOI names one thing. If it is in use for something else, on this journal or
 * another one, the import must not take it away or give it twice.
 */
final class Identifiers
{
    /** @var array<string, Doi> those that the article or issue has got so far. Its versions can share one */
    private array $own = [];

    public function __construct(private readonly DoiAssigner $assigner, private readonly PublicIdentifiers $further) {}

    /** Call it before the next article or issue. */
    public function startNext(): void
    {
        $this->own = [];
    }

    /** What a publisher calls it. */
    public function publisherId(Element $element): ?string
    {
        return $this->identifier($element, 'public');
    }

    public function doi(Element $element, Session $session): ?Doi
    {
        // Older ones can have signs that no new one may have, but none has a space or a line break.
        $name = $session->valid($this->identifier($element, 'doi'), ['max:255', 'regex:/^10(\.\d+)+\/[^\s\p{C}]+$/Du']);

        if ($name === null || isset($this->own[$name])) {
            return $name === null ? null : $this->own[$name];
        }

        $this->assigner->lock();

        if ($this->assigner->isFree($name)) {
            return $this->own[$name] = Doi::create(['context_id' => $session->journal->id, 'doi' => $name]);
        }

        $unused = Doi::query()->where('doi', $name)
            ->where('context_id', $session->journal->id)
            ->whereDoesntHave('publications')->whereDoesntHave('galleys')->whereDoesntHave('issue')->whereDoesntHave('reviewAssignment');

        // One of several with this name is not free either.
        if (($free = $unused->first()) === null || Doi::query()->where('doi', $name)->count() > 1) {
            $session->warning('plugins.importexport.native.import.warning.doiInUse', ['doi' => $name]);

            return null;
        }

        return $this->own[$name] = $free;
    }

    /** Those beside the DOI, e.g. a URN, if the journal has a plugin for them. The item has been saved. */
    public function takeFurther(Element $element, Publication|Galley|SubmissionFile|Issue $item, Session $session): void
    {
        foreach ($this->further->all() as $identifier) {
            $value = $this->identifier($element, $identifier->name());

            if (blank($value) || $item::field($identifier->name()) === null) {
                continue;
            }

            $this->further->lock($session->journal);

            $this->further->isFree($identifier, $value, $item, $session->journal)
                ? $item->forceFill([$identifier->name() => $value])->save()
                : $session->warning('plugins.importexport.native.import.warning.identifierInUse', ['name' => $identifier->title(), 'identifier' => $value]);
        }
    }

    private function identifier(Element $element, string $type): ?string
    {
        return array_find(
            $element->all('id'),
            fn (Element $id) => $id->attribute('type') === $type && $id->attribute('advice') === 'update',
        )?->value();
    }
}
