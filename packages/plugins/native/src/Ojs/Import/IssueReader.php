<?php

namespace NativeXml\Ojs\Import;

use App\Actions\Issues\SaveIssueGalley;
use App\Enums\IssueAccess;
use App\Events\IssueImported;
use App\Models\Issue;
use App\Models\IssueFile;
use App\Models\IssueGalley;
use NativeXml\Identity;
use NativeXml\Import\Contents;
use NativeXml\Import\Covers;
use NativeXml\Import\Session;
use Pkp\Core\Context\ContextIdentity;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Rules\UrlPath;

/** Takes an issue out of the file, without its articles. */
final readonly class IssueReader
{
    public function __construct(
        private Issues $issues,
        private Covers $covers,
        private Contents $contents,
        private SaveIssueGalley $saveGalley,
        private IssueSections $sections,
        private ContextIdentity $context,
        private Identity $identity,
    ) {}

    /** The issue as it is in the journal already, or a new one. */
    public function take(Element $element, Session $session): Issue
    {
        $session->identifiers->startNext();
        $session->sections->forgetNames();
        $identification = $this->issues->read($element->child('issue_identification') ?? new Element('issue_identification', [], $element->line), $session);
        $title = new Issue($identification)->identification() ?: __('plugins.importexport.native.line', ['line' => $element->line]);
        $session->place = __('plugins.importexport.native.issue', ['title' => $title]);
        $session->reportUnknown($element);

        $issues = Issues::identifies($element->child('issue_identification')) ? $this->issues->find($identification, $session) : collect();

        if ($issues->count() > 1) {
            $session->error('plugins.importexport.native.import.error.severalIssues', ['issue' => $title]);
        } elseif ($issues->isNotEmpty()) {
            $session->warning('plugins.importexport.native.import.error.issueIdentificationDuplicate', [
                'issueId' => $issues->first()->id, 'issueIdentification' => $title,
            ]);
        }

        $issue = $issues->first() ?? $this->create($element, $identification, $title, $session);

        foreach ($element->allIn('sections', 'section') as $section) {
            $this->sections->take($section, $title, $session);
        }

        return $issue;
    }

    /** @param array<string, mixed> $identification */
    private function create(Element $element, array $identification, string $title, Session $session): Issue
    {
        $journal = $session->context;
        $locale = $journal->primary_locale;
        $isPublished = Session::isTrue($element->attribute('published'));

        $issue = $journal->issues()->make([
            ...$identification,
            'published' => $isPublished,
            'date_published' => $session->date($element->text('date_published')) ?? ($isPublished ? now() : null),
            // Whoever had to be told was told where the file is from.
            'date_notified' => $session->date($element->text('date_notified')),
            'open_access_date' => $session->date($element->text('open_access_date')),
            'access_status' => IssueAccess::tryFrom((int) $element->attribute('access_status')) ?? IssueAccess::Open,
            'url_path' => $this->urlPath($element, $session),
            'publisher_id' => $session->identifiers->publisherId($element),
            'description' => $element->localized('description', $locale),
        ]);
        $issue->fill($this->identity->read($element, $issue, $locale));

        if ($isPublished) {
            $this->context->giveTo($issue, $journal);
        }

        $covers = $this->covers->take($element, 'issueCover', $locale, $session);
        $issue->cover_image = array_map(fn (array $cover) => $cover['uploadName'], $covers);
        $issue->cover_image_alt_text = array_filter(array_map(fn (array $cover) => $cover['altText'], $covers), filled(...));
        $issue->doi()->associate($session->identifiers->doi($element, $session));
        $issue->save();
        $issue->setRelation('context', $journal);
        $session->identifiers->takeFurther($element, $issue, $session);
        $session->pluginFields->take($element, $issue, $session);

        foreach ($element->allIn('issue_galleys', 'issue_galley') as $position => $galley) {
            $this->takeGalley($galley, $position, $issue, $session);
        }

        if ($isPublished && Session::isTrue($element->attribute('current'))) {
            $journal->update(['current_issue_id' => $issue->id]);
        }

        if ($modified = $session->date($element->text('last_modified'))) {
            Issue::withoutTimestamps(fn () => $issue->update(['last_modified' => $modified]));
        }

        IssueImported::dispatch($issue, $session->actor);
        $session->run->report->item(__('issue.issues'), $title, $issue->id);

        return $issue;
    }

    private function urlPath(Element $element, Session $session): ?string
    {
        $path = $session->valid($element->attribute('url_path'), [new UrlPath]);

        if ($path !== null && $session->context->issues()->where('url_path', $path)->exists()) {
            $session->warning('plugins.importexport.native.import.warning.pathInUse', ['path' => $path]);

            return null;
        }

        return $path;
    }

    private function takeGalley(Element $element, int $position, Issue $issue, Session $session): void
    {
        $file = $element->child('issue_file');
        $upload = $file === null ? null : $this->contents->take($file, $file->text('original_file_name') ?? $file->text('file_name') ?? 'issue', $session);

        if ($upload === null) {
            $file === null && $session->error('plugins.importexport.common.error.import.issueGalleyFileMissing');

            return;
        }

        $galley = new IssueGalley(['issue_id' => $issue->id]);
        $saved = $this->saveGalley->handle($galley->setRelation('issue', $issue), [
            'label' => $element->text('label') ?? '',
            'locale' => $element->attribute('locale') ?? $issue->context->primary_locale,
            'seq' => $position,
            'publisher_id' => $session->identifiers->publisherId($element),
        ], $upload);

        // The file is as old as it was where it is from.
        $dates = array_filter([
            'date_uploaded' => $session->date($file->text('date_uploaded')),
            'date_modified' => $session->date($file->text('date_modified')),
        ]);
        IssueFile::withoutTimestamps(fn () => $saved->file->update($dates));
    }
}
