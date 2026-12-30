<?php

namespace NativeXml\Export;

use Pkp\Core\Models\Model;

/**
 * Writes what a galley and a publication format have in common. The application opens and closes the element, and can write more
 * into it:
 *
 *     $xml->open('publication_format', [...$this->representations->attributes($format), 'available' => …]);
 *     $this->representations->writeContents($writer, $format, $format->name->all(), $files);
 *     …
 *     $xml->close();
 */
final readonly class RepresentationWriter
{
    /**
     * A galley, which has nothing more.
     *
     * @param  string  $name  of the element
     * @param  array<string, string>  $labels  what readers see, by language
     * @param  list<int>  $files  ids of the submission files that were written
     */
    public function write(Writer $writer, string $name, Model $representation, array $labels, array $files): void
    {
        $writer->xml->open($name, ['locale' => $representation->getAttribute('locale'), ...$this->attributes($representation)]);
        $this->writeContents($writer, $representation, $labels, array_intersect([$representation->getAttribute('submission_file_id')], $files));
        $writer->xml->close();
    }

    /** @return array<string, string|int|null> */
    public function attributes(Model $representation): array
    {
        return [
            'url_path' => $representation->getAttribute('url_path'),
            'approved' => $representation->getAttribute('is_approved') ? 'true' : 'false',
        ];
    }

    /**
     * @param  array<string, string>  $labels  what readers see, by language
     * @param  array<int>  $files  ids of its submission files that were written
     */
    public function writeContents(Writer $writer, Model $representation, array $labels, array $files): void
    {
        $xml = $writer->xml;
        $writer->identifiers($representation->id, $representation->getAttribute('publisher_id'), $representation->getRelationValue('doi'));
        $writer->furtherIdentifiers($representation);
        $writer->pluginFields($representation);

        foreach ($labels as $locale => $label) {
            $xml->required('name', $label, ['locale' => $locale]);
        }

        $xml->leaf('seq', (int) $representation->getAttribute('seq'));

        if (filled($address = $representation->getAttribute('remote_url'))) {
            $xml->open('remote', ['src' => $address])->close();

            return;
        }

        foreach ($files as $file) {
            $xml->open('submission_file_ref', ['id' => $file])->close();
        }
    }
}
