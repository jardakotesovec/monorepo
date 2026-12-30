<?php

namespace App\Website;

use Pkp\Core\Support\Html;
use Pkp\Core\Website\HtmlText;
use Pkp\Galleys\Galley;

/** The full text of an article in HTML, with what it can say about the journal and link to. */
final readonly class HtmlGalley
{
    public function __construct(private HtmlText $text) {}

    /**
     * The text with addresses that work.
     *
     * @param  Galley  $galley  with its file, publication, issue, submission and journal
     * @param  bool  $isOpen  everybody can read it
     */
    public function contents(Galley $galley, bool $isOpen): string
    {
        $publication = $galley->publication;
        $journal = $publication->submission->context;

        return $this->text->contents(
            $galley->submissionFile,
            $publication,
            $isOpen,
            address: $galley->downloadUrl(...),
            // ojs://article/12, ojs://issue/3
            link: fn (string $kind, ?string $id) => match ($kind) {
                'journal' => url($id ?? $journal->path),
                'article' => $id === null ? null : url("$journal->path/article/view/$id"),
                'issue' => url("$journal->path/issue/".($id === null ? 'current' : "view/$id")),
                default => null,
            },
            words: [
                '{$issueTitle}' => $publication->issue?->identification(),
                '{$journalTitle}' => (string) $journal->name,
                '{$currentUrl}' => $galley->url(),
            ],
        );
    }

    /** For titles in lists of files and the like. */
    public static function titleOf(Galley $galley): string
    {
        return __('submission.representationOfTitle', [
            'representation' => $galley->label,
            'title' => Html::text($galley->publication->fullTitle()),
        ]);
    }
}
