<?php

namespace NativeXml\Ojs\Import;

use App\Enums\PublicationAccess;
use App\Models\Issue;
use NativeXml\Import\Publications;
use NativeXml\Import\Representations;
use NativeXml\Import\Session;
use NativeXml\Import\SubmissionFiles;
use NativeXml\Import\Submissions;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** Takes an article out of the file. Its versions have an issue, a way to get access, and galleys. */
final readonly class Articles
{
    public function __construct(
        private Issues $issues,
        private Submissions $submissions,
        private Publications $publications,
        private Representations $representations,
    ) {}

    /** @param Issue|null $around the issue in which it is written, if any */
    public function take(Element $element, ?Issue $around, Session $session): void
    {
        $this->submissions->take($element, $session, fn (Element $version, Submission $article, SubmissionFiles $files) => $this->takeVersion($version, $article, $around, $files, $session));
    }

    private function takeVersion(Element $element, Submission $article, ?Issue $around, SubmissionFiles $files, Session $session): Publication
    {
        $issue = $this->issue($element, $around, $session);
        $status = $this->status($element, $issue);

        $version = $this->publications->take($element, $article, [
            'status' => $status,
            'section_id' => $session->sections->of($element, $article, $session)?->id,
            'date_published' => Publications::dateOf($element, $status, $issue?->date_published, $session),
            'issue_id' => $issue?->id,
            'access_status' => PublicationAccess::tryFrom((int) $element->attribute('access_status')) ?? PublicationAccess::AsIssue,
            'seq' => Session::seq($element->attribute('seq'), 0),
            'pages' => $element->text('pages'),
        ], $session);

        foreach ($element->all('article_galley') as $position => $galley) {
            $this->takeGalley($galley, $position, $version, $files, $session);
        }

        return $version;
    }

    private function issue(Element $element, ?Issue $around, Session $session): ?Issue
    {
        $identification = $element->child('issue_identification');

        return match (true) {
            // An empty one says that this version is in no issue, although others are.
            $identification === null => $around,
            Issues::identifies($identification) => $this->issues->forArticle($identification, $session),
            default => null,
        };
    }

    private function status(Element $element, ?Issue $issue): PublicationStatus
    {
        $status = Publications::statusOf($element);

        // What waits for an issue that is out already would wait forever, and without an issue as well.
        return match (true) {
            $status !== PublicationStatus::Scheduled => $status,
            $issue === null => PublicationStatus::Queued,
            $issue->published => PublicationStatus::Published,
            default => $status,
        };
    }

    private function takeGalley(Element $element, int $position, Publication $version, SubmissionFiles $files, Session $session): void
    {
        $locale = $element->attribute('locale') ?? $version->submission->locale;
        $names = $element->localized('name', $locale);
        $galley = $version->galleys()->make(['label' => $session->valid($names[$locale] ?? array_first($names), ['max:255']) ?? '', 'locale' => $locale]);

        $this->representations->take($element, $position, $version, $galley, $files, $session);
    }
}
