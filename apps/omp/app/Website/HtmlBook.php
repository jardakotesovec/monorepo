<?php

namespace App\Website;

use App\Models\PublicationFormat;
use App\Sales\FileAccess;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Website\HtmlText;

/** The full text of a book or chapter in HTML, with what it can say about the press and link to. */
final readonly class HtmlBook
{
    public function __construct(private HtmlText $text) {}

    /**
     * The text with addresses that work.
     *
     * @param  PublicationFormat  $format  with its publication, submission and press
     */
    public function contents(PublicationFormat $format, SubmissionFile $file): string
    {
        $publication = $format->publication;
        $press = $publication->submission->context;

        return $this->text->contents(
            $file,
            $publication,
            isOpen: $publication->isPublished() && $format->isOffered() && FileAccess::isOpenToAll($file, $press),
            address: $format->downloadUrl(...),
            // omp://monograph/12
            link: fn (string $kind, ?string $id) => match ($kind) {
                'press' => url($id ?? $press->path),
                'monograph' => $id === null ? null : url("$press->path/catalog/book/$id"),
                default => null,
            },
            words: ['{$pressTitle}' => (string) $press->name, '{$currentUrl}' => $format->fileUrl($file)],
        );
    }
}
