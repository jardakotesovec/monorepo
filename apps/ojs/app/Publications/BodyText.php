<?php

namespace App\Publications;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use stdClass;

/**
 * The text of an article as it is written in the editor of this site: a JSON
 * file with a document of Tiptap for each language, and the citation style of
 * all of them.
 */
final readonly class BodyText
{
    public function __construct(#[Storage('local')] private Filesystem $disk) {}

    public static function fileOf(Publication $publication): ?SubmissionFile
    {
        return $publication->files()->where('file_stage', FileStage::BodyText)->oldest('submission_file_id')->first()
            ?->setRelation('submission', $publication->submission);
    }

    /** @return array{documents: array<string, stdClass>, citationStyle: string|null} documents by language */
    public function read(Publication $publication): array
    {
        $path = self::fileOf($publication)?->file?->path;
        // As objects, because an empty one would come back as a list.
        $content = json_decode($path === null ? '' : (string) $this->disk->get($path));
        $content = $content instanceof stdClass ? $content : new stdClass;
        // Texts from before there were languages are the document itself, or have it in "doc".
        $documents = $this->isDocument($content) ? $content : $content->doc ?? null;

        return [
            'documents' => $this->isDocument($documents)
                ? [$publication->submission->locale => $documents]
                : array_filter((array) $documents, $this->isDocument(...)),
            'citationStyle' => is_string($content->citationStyle ?? null) ? $content->citationStyle : null,
        ];
    }

    private function isDocument(mixed $value): bool
    {
        return $value instanceof stdClass && ($value->type ?? null) === 'doc';
    }
}
