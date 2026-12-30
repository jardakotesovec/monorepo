<?php

namespace NativeXml;

use Pkp\Core\Context\ContextIdentity;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Model;
use Pkp\Core\Xml\XmlBuilder;

/** What the context was called when something was published. The elements have the names of ContextIdentity::FIELDS. */
final readonly class Identity
{
    public function __construct(private FieldRegistry $fields) {}

    /** @param string ...$names in the order of the format */
    public function write(XmlBuilder $xml, Model $published, string ...$names): void
    {
        foreach ($names as $name) {
            $field = $this->fieldsOf($published)[$name];
            $value = $published->getAttribute($field->name);

            $field->localized ? $xml->localized($name, $value) : $xml->leaf($name, $value);
        }
    }

    /**
     * @param  string  $locale  the language of texts that name none
     * @return array<string, mixed> for the attributes of $published
     */
    public function read(Element $element, Model $published, string $locale): array
    {
        $values = [];

        foreach ($this->fieldsOf($published) as $name => $field) {
            $values[$field->name] = $field->localized ? $element->localized($name, $locale) : $element->text($name);
        }

        return $values;
    }

    /** @return array<string, Field> by their names in the files */
    private function fieldsOf(Model $published): array
    {
        return array_intersect_key(
            array_column($this->fields->for($published::class), null, 'storageName'),
            array_flip(ContextIdentity::FIELDS),
        );
    }
}
