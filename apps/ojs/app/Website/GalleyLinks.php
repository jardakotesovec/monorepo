<?php

namespace App\Website;

use App\Models\Issue;
use App\Models\IssueGalley;
use App\Payments\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Pkp\Core\Files\MimeType;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Galleys\Galley;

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
                    $galley->id,
                    Languages::label((string) $galley->label, $galley->locale),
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
     * The same for a list, without data sets and the like. They are on the page of the article.
     *
     * @param  iterable<Publication>  $publications
     * @return array<int, list<GalleyLink>>
     */
    public function textsOfArticles(Journal $journal, iterable $publications): array
    {
        return array_map(
            fn (array $links) => array_values(array_filter($links, fn (GalleyLink $link) => ! $link->isSupplementary)),
            $this->ofArticles($journal, $publications),
        );
    }

    /**
     * The same for publications of several journals.
     *
     * @param  Collection<int, Publication>  $publications
     * @return array<int, list<GalleyLink>>
     */
    public function textsOfAnyJournal(Collection $publications): array
    {
        $links = [];

        foreach ($publications->groupBy('submission.context_id') as $ofJournal) {
            $links += $this->textsOfArticles($ofJournal->first()->submission->context, $ofJournal);
        }

        return $links;
    }

    /** @return list<GalleyLink> of the issue as a whole. It needs `galleys.file` and its journal */
    public function ofIssue(Issue $issue): array
    {
        $reader = $this->access->of($this->request, $issue->context);

        return $issue->galleys->map(fn (IssueGalley $galley) => new GalleyLink(
            $galley->id,
            Languages::label((string) $galley->label, $galley->locale),
            $galley->url(),
            $this->icon((string) $galley->file?->file_type),
            false,
            $reader->toIssue($issue, $galley->file?->file_type === 'application/pdf'),
        ))->values()->all();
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
