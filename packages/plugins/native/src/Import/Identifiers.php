<?php

namespace NativeXml\Import;

use NativeXml\Format;
use Pkp\Core\Dois\DoiAssigner;
use Pkp\Core\Dois\DoiUpkeep;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Model;

/**
 * Takes the identifiers of something out of the file.
 *
 * A DOI names one thing. If it is in use for something else, in this context or
 * another one, the import must not take it away or give it twice.
 */
final class Identifiers
{
    /** @var array<string, Doi> those that the present work has got so far. Its versions can share one */
    private array $own = [];

    public function __construct(private readonly DoiAssigner $assigner, private readonly DoiUpkeep $upkeep, private readonly PublicIdentifiers $further) {}

    /** Call it before the next work. */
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
            return $this->own[$name] = Doi::create(['context_id' => $session->context->id, 'doi' => $name]);
        }

        $free = $this->upkeep->unused($session->context)->where('doi', $name)->first();

        // One of several with this name is not free either.
        if ($free === null || Doi::query()->where('doi', $name)->count() > 1) {
            $session->warning('plugins.importexport.native.import.warning.doiInUse', ['doi' => $name]);

            return null;
        }

        return $this->own[$name] = $free;
    }

    /** Those beside the DOI, e.g. a URN, if the context has a plugin for them. The item has been saved. */
    public function takeFurther(Element $element, Model $item, Session $session): void
    {
        foreach ($this->further->all() as $identifier) {
            $field = IdentifiedKind::fieldOf($item, $identifier);
            $value = $field === null ? null : $this->identifier($element, Format::typeOf($field));

            if ($value === null) {
                continue;
            }

            $this->further->lock($session->context);

            $this->further->isFree($identifier, $value, $item, $session->context)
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
