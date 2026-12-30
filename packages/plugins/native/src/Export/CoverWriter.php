<?php

namespace NativeXml\Export;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Pkp\Core\Application\ApplicationDefinition;

final readonly class CoverWriter
{
    public function __construct(#[Storage('public')] private Filesystem $disk, private ApplicationDefinition $application) {}

    /**
     * @param  array<string, array{uploadName: string, altText?: string|null}>  $covers  by language
     * @param  string  $missing  text for one whose file is not there, about the thing with this $id
     */
    public function write(Writer $writer, array $covers, string $missing, int $id, string $place): void
    {
        $directory = "{$this->application->context()->directory}/{$writer->context->id}";
        $there = [];

        foreach ($covers as $locale => $cover) {
            $path = "$directory/{$cover['uploadName']}";

            $this->disk->exists($path)
                ? $there[$locale] = $cover
                : $writer->report->warning(__($missing, ['id' => $id, 'path' => $path]), $place);
        }

        if ($there === []) {
            return;
        }

        $writer->xml->open('covers');

        foreach ($there as $locale => $cover) {
            $writer->xml->open('cover', ['locale' => $locale]);
            $writer->xml->leaf('cover_image', $cover['uploadName']);
            $writer->xml->required('cover_image_alt_text', $cover['altText'] ?? '');
            $writer->embed($this->disk->readStream("$directory/{$cover['uploadName']}"));
            $writer->xml->close();
        }

        $writer->xml->close();
    }
}
