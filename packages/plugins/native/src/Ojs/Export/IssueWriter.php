<?php

namespace NativeXml\Ojs\Export;

use App\Models\Issue;
use App\Models\IssueGalley;
use Closure;
use NativeXml\Export\CoverWriter;
use NativeXml\Export\Writer;
use NativeXml\Format;
use NativeXml\Identity;
use NativeXml\Ojs\ArticleFormat;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;

/** Writes an issue: what it says about itself, the sections of its articles, its galleys and the articles. */
final readonly class IssueWriter
{
    public const array RELATIONS = ['doi', 'galleys.file'];

    /** Articles have files and many parts, so there are not many at a time. */
    private const int ARTICLES = 10;

    public function __construct(private ArticleWriter $articles, private CoverWriter $covers, private Identity $identity) {}

    /** @param Closure(): void $onArticle after each article */
    public function write(Writer $writer, Issue $issue, Closure $onArticle): void
    {
        $xml = $writer->xml;
        $journal = $issue->context;
        $place = __('plugins.importexport.native.issue', ['title' => $issue->identification()]);

        $xml->open('issue', [
            'published' => (int) $issue->published,
            'current' => (int) ($journal->getAttribute('current_issue_id') === $issue->id),
            'access_status' => $issue->access_status->value,
            'url_path' => $issue->url_path,
        ]);
        $writer->identifiers($issue->id, $issue->publisher_id, $issue->doi);
        $writer->furtherIdentifiers($issue);
        $writer->pluginFields($issue);
        $xml->localized('description', $issue->description);
        self::writeIdentification($writer, $issue);

        foreach (['date_published', 'date_notified', 'last_modified', 'open_access_date'] as $date) {
            $xml->leaf($date, $issue->$date?->format('Y-m-d'));
        }

        $this->identity->write($xml, $issue, 'contextName', 'contextAbbreviation', 'contextPrimaryLocale', 'onlineIssn', 'printIssn', 'publisher', 'publisherLocation');
        $this->writeSections($writer, $issue);
        $this->covers->write(
            $writer,
            array_filter(array_map($issue->cover(...), array_combine($locales = array_keys($issue->cover_image->all()), $locales))),
            'plugins.importexport.common.error.issueCoverImageMissing', $issue->id, $place,
        );

        $xml->open('issue_galleys');
        $issue->galleys->each(fn (IssueGalley $galley) => $this->writeGalley($writer, $galley, $place));
        $xml->close();

        $xml->open('articles');
        Submission::query()
            ->whereHas('publications', fn ($publications) => $publications->where('issue_id', $issue->id))
            ->with($this->articles->relations())
            ->lazyById(self::ARTICLES, 'submission_id')
            ->each(function (Submission $submission) use ($writer, $issue, $journal, $onArticle) {
                $this->articles->write($writer, $submission->setRelation('context', $journal), $issue);
                $onArticle();
            });
        $xml->close();

        $xml->close();
        $writer->report->item(__('issue.issues'), $issue->identification(), $issue->id);
    }

    /**
     * What readers know an issue by.
     *
     * @param  Issue|null  $issue  null to say that there is none
     */
    public static function writeIdentification(Writer $writer, ?Issue $issue): void
    {
        $writer->xml->open('issue_identification');

        if ($issue !== null) {
            // Without any of these it could not be found again.
            $isHidden = ! ($issue->show_volume || $issue->show_number || $issue->show_year || $issue->show_title);
            $writer->xml->leaf('volume', $issue->show_volume || $isHidden ? $issue->volume : null);
            $writer->xml->leaf('number', $issue->show_number || $isHidden ? $issue->number : null);
            $writer->xml->leaf('year', $issue->show_year || $isHidden ? $issue->year : null);

            if ($issue->show_title || $isHidden) {
                $writer->xml->localized('title', $issue->title);
            }
        }

        $writer->xml->close();
    }

    private function writeSections(Writer $writer, Issue $issue): void
    {
        // Also those of the versions in other issues: an article is written with all its versions.
        $sections = $issue->context->sections()
            ->whereHas('publications', fn ($publications) => $publications
                ->whereHas('submission.publications', fn ($publications) => $publications->where('issue_id', $issue->id)))
            ->orderBy('seq')->orderBy('section_id')->get();

        if ($sections->isEmpty()) {
            return;
        }

        $writer->xml->open('sections');
        $sections->each(fn (Section $section) => $this->writeSection($writer, $section, $issue->context->primary_locale));
        $writer->xml->close();
    }

    private function writeSection(Writer $writer, Section $section, string $primaryLocale): void
    {
        $writer->xml->open('section', [
            'ref' => Format::nameOf($section, $primaryLocale),
            'review_form_id' => $section->review_form_id,
            'seq' => (int) $section->seq,
            ...array_map(fn (string $flag) => (int) $section->$flag, array_combine(ArticleFormat::SECTION_FLAGS, ArticleFormat::SECTION_FLAGS)),
            'abstract_word_count' => $section->abstract_word_count,
        ]);
        $writer->identifiers($section->id);
        $writer->xml->localized('abbrev', $section->abbreviation);
        $writer->xml->localized('policy', $section->policy);
        $writer->xml->localized('title', $section->title);
        $writer->xml->close();
    }

    private function writeGalley(Writer $writer, IssueGalley $galley, string $place): void
    {
        $file = $galley->file?->setRelation('issue', $galley->issue);

        if ($file === null || ! $writer->files->exists($file->path())) {
            $writer->report->warning(__('plugins.importexport.common.error.issueGalleyFileMissing', ['id' => "$galley->id ($galley->label)", 'path' => $file?->path()]), $place);

            return;
        }

        $xml = $writer->xml;
        $xml->open('issue_galley', ['locale' => $galley->locale]);
        $xml->required('label', (string) $galley->label);
        $writer->identifiers($galley->id, $galley->publisher_id);
        $xml->open('issue_file')
            ->leaf('file_name', $file->file_name)
            ->leaf('file_type', $file->file_type)
            ->leaf('file_size', $file->file_size)
            ->leaf('content_type', $file->content_type)
            ->required('original_file_name', (string) $file->original_file_name)
            ->leaf('date_uploaded', $file->date_uploaded->format('Y-m-d'))
            ->leaf('date_modified', $file->date_modified->format('Y-m-d'));
        $writer->embed($writer->files->readStream($file->path()));
        $xml->close();
        $xml->close();
    }
}
