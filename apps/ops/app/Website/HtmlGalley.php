<?php

namespace App\Website;

use Pkp\Core\Support\Html;
use Pkp\Core\Website\HtmlText;
use Pkp\Galleys\Galley;

/** The full text of a preprint in HTML, with what it can say about the server and link to. */
final readonly class HtmlGalley
{
    public function __construct(private HtmlText $text) {}

    /**
     * The text with addresses that work.
     *
     * @param  Galley  $galley  with its file, publication, submission and server
     */
    public function contents(Galley $galley): string
    {
        $publication = $galley->publication;
        $server = $publication->submission->context;

        return $this->text->contents(
            $galley->submissionFile,
            $publication,
            isOpen: $publication->isPublished(),
            address: $galley->downloadUrl(...),
            // ops://preprint/12
            link: fn (string $kind, ?string $id) => match ($kind) {
                'server' => url($id ?? $server->path),
                'preprint' => $id === null ? null : url("$server->path/preprint/view/$id"),
                default => null,
            },
            words: ['{$serverTitle}' => (string) $server->name, '{$currentUrl}' => $galley->url()],
        );
    }

    /** For the title of its page and the like. */
    public static function titleOf(Galley $galley): string
    {
        return __('submission.representationOfTitle', [
            'representation' => $galley->label,
            'title' => Html::text($galley->publication->fullTitle()),
        ]);
    }
}
