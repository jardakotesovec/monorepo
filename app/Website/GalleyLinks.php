<?php

namespace App\Website;

use App\Files\MimeType;
use App\Localization\Languages;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\IssueGalley;
use App\Models\Journal;
use App\Models\Publication;
use App\Payments\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** The full texts of articles and issues with what the present reader may open. */
final readonly class GalleyLinks
{
    /** What the publications need besides Articles::SUMMARY. */
    public const array WITH = ['galleys.submissionFile.file'];

    public function __construct(private Access $access, private Request $request) {}

    /**
     * @param  iterable<Publication>  $publications  of one journal, with Articles::SUMMARY and self::WITH
     * @return array<int, list<GalleyLink>> by id of the publication, the article itself before data sets and the like
     */
    public function ofArticles(Journal $journal, iterable $publications): array
    {
        $reader = $this->access->of($this->request, $journal)->prepare($publications);
        $links = [];

        foreach ($publications as $publication) {
            $links[$publication->id] = $publication->galleys
                ->filter(fn (Galley $galley) => $galley->isListed())
                ->sortBy(fn (Galley $galley) => $galley->isSupplementary())
                ->map(fn (Galley $galley) => new GalleyLink(
                    $this->label($galley),
                    $galley->url(),
                    $galley->isRemote() ? 'remote' : $this->icon($galley->submissionFile->file->mimetype),
                    $galley->isSupplementary(),
                    $reader->toArticle($publication, $galley->mimetype() === 'application/pdf'),
                ))
                ->values()
                ->all();
        }

        return $links;
    }

    /**
     * The same for publications of several journals.
     *
     * @param  Collection<int, Publication>  $publications
     * @return array<int, list<GalleyLink>>
     */
    public function ofAnyJournal(Collection $publications): array
    {
        $links = [];

        foreach ($publications->groupBy('submission.context_id') as $ofJournal) {
            $links += $this->ofArticles($ofJournal->first()->submission->journal, $ofJournal);
        }

        return $links;
    }

    /** @return list<GalleyLink> of the issue as a whole. It needs `galleys.file` and its journal */
    public function ofIssue(Issue $issue): array
    {
        $reader = $this->access->of($this->request, $issue->journal);

        return $issue->galleys->map(fn (IssueGalley $galley) => new GalleyLink(
            $this->label($galley),
            $galley->url(),
            $this->icon((string) $galley->file?->file_type),
            false,
            $reader->toIssue($issue, $galley->file?->file_type === 'application/pdf'),
        ))->values()->all();
    }

    /** E.g. "PDF (French (Canada))" on an English page. */
    private function label(Galley|IssueGalley $galley): string
    {
        $page = app()->getLocale();

        return blank($galley->locale) || $galley->locale === $page
            ? (string) $galley->label
            : "$galley->label (".Languages::nameInText($galley->locale, $page).')';
    }

    private function icon(string $type): string
    {
        return match (true) {
            $type === 'application/pdf' => 'pdf',
            MimeType::isHtml($type) => 'html',
            in_array($type, ['text/csv', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'], true) => 'spreadsheet',
            default => 'other',
        };
    }
}
