<?php

namespace NativeXml\Import;

use App\Files\PublicFiles;
use App\Files\TextImages;
use App\ImportExport\Xml\Element;

/** Takes the cover images of an article or issue out of the file. */
final readonly class Covers
{
    public function __construct(private Contents $contents, private PublicFiles $files) {}

    /**
     * @param  string  $name  for the file on the disk
     * @return array<string, array<string, mixed>> by language
     */
    public function take(Element $element, string $name, string $default, Session $session): array
    {
        $covers = [];

        foreach ($element->allIn('covers', 'cover') as $cover) {
            $locale = $cover->attribute('locale') ?? $default;
            $upload = $this->contents->take($cover, $cover->text('cover_image') ?? $name, $session);

            if ($upload === null) {
                continue;
            }

            // What it is follows from the contents, not from the name.
            if (! isset(TextImages::TYPES[$upload->file_type])) {
                $session->warning('plugins.importexport.common.error.invalidFileExtension');
                $this->contents->discard($upload);

                continue;
            }

            $covers[$locale] = [
                ...$this->files->add($session->journal, $upload, "{$name}_$locale"),
                'altText' => $cover->text('cover_image_alt_text'),
            ];
        }

        return $covers;
    }
}
