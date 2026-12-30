<?php

namespace NativeXml\Ops\Import;

use NativeXml\Import\Publications;
use NativeXml\Import\Representations;
use NativeXml\Import\Session;
use NativeXml\Import\SubmissionFiles;
use NativeXml\Import\Submissions;
use NativeXml\Ops\Relation;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** Takes a preprint out of the file. Its versions have a relation to an article, and galleys. */
final readonly class Preprints
{
    public function __construct(
        private Submissions $submissions,
        private Publications $publications,
        private Representations $representations,
        private Relation $relation,
    ) {}

    public function take(Element $element, Session $session): void
    {
        $this->submissions->take($element, $session, fn (Element $version, Submission $preprint, SubmissionFiles $files) => $this->takeVersion($version, $preprint, $files, $session));
    }

    private function takeVersion(Element $element, Submission $preprint, SubmissionFiles $files, Session $session): Publication
    {
        $status = Publications::statusOf($element);
        $date = Publications::dateOf($element, $status, null, $session);

        $version = $this->publications->take($element, $preprint, [
            'status' => Publications::statusOn($date, $status, $session),
            'section_id' => $session->sections->of($element, $preprint, $session)?->id,
            'date_published' => $date,
            'pages' => $element->text('pages'),
            ...$this->relation->read($element, $session),
        ], $session);

        foreach ($element->all('preprint_galley') as $position => $galley) {
            $this->takeGalley($galley, $position, $version, $files, $session);
        }

        return $version;
    }

    private function takeGalley(Element $element, int $position, Publication $version, SubmissionFiles $files, Session $session): void
    {
        $locale = $element->attribute('locale') ?? $version->submission->locale;
        $names = $element->localized('name', $locale);
        $galley = $version->galleys()->make(['label' => $session->valid($names[$locale] ?? array_first($names), ['max:255']) ?? '', 'locale' => $locale]);

        $this->representations->take($element, $position, $version, $galley, $files, $session);
    }
}
