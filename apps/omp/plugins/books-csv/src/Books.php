<?php

namespace BooksCsv;

use App\Actions\SavePublicationFormat;
use App\Enums\WorkType;
use App\Models\PublicationDate;
use App\Models\PublicationFormat;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Validator;
use Pkp\Core\Actions\Files\AddSubmissionFile;
use Pkp\Core\Actions\Publications\PublishPublication;
use Pkp\Core\Actions\Publications\SaveContributor;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Dois\DoiAssigner;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Files\Uploads;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\Submission;

/** Makes a book in the catalog: with its authors, and with one format, which has the file and the DOI. */
final readonly class Books
{
    /** The codes of ONIX for "available", "publication date" and a date that is only a year. */
    private const string AVAILABLE = '20';

    private const string PUBLICATION_DATE = '01';

    private const string YEAR = '05';

    public function __construct(
        private SaveContributor $saveContributor,
        private SavePublicationFormat $saveFormat,
        private AddSubmissionFile $addFile,
        private PublishPublication $publish,
        private DoiAssigner $dois,
        private Uploads $uploads,
        private ActivityLog $log,
    ) {}

    /** @param array<string, string> $row that was checked */
    public function create(array $row, Run $run, string $place): void
    {
        $book = $run->context->submissions()->create([
            'locale' => $row['locale'],
            'status' => SubmissionStatus::Queued,
            'stage_id' => WorkflowStage::Production,
            'submission_progress' => '',
            'work_type' => $row['isEditedVolume'] === '1' ? WorkType::EditedVolume : WorkType::Monograph,
            'date_submitted' => now(),
            'date_last_activity' => now(),
            'last_modified' => now(),
        ])->setRelation('context', $run->context);

        $publication = $book->publications()->create([
            'status' => PublicationStatus::Queued,
            Series::keyName() => $this->series($row['seriesPath'], $run, $place)?->id,
            'title' => [$row['locale'] => $row['title']],
            'abstract' => array_filter([$row['locale'] => $row['abstract']]),
            // Its year is all that is known. One that is still to come does not make it wait.
            'date_published' => $row['year'] === '' ? today() : Date::createFromDate($row['year'], 1, 1)->startOfDay()->min(today()),
            'last_modified' => now(),
        ])->setRelation('submission', $book);
        $book->update(['current_publication_id' => $publication->id]);
        $this->log->record($book, SubmissionLogEvent::Imported, $run->user);

        $this->addAuthors($publication, $row, $run, $place);
        $this->addFormat($publication, $row, $run);
        $this->publish->handle($publication, $run->user);

        $run->report->item(__('article.articles'), $row['title'], $book->id);
    }

    private function series(string $path, Run $run, string $place): ?Series
    {
        $series = $path === '' ? null : $run->context->sections()->where('path', $path)->first();

        if ($series === null && $path !== '') {
            $run->report->warnIfDone(__('plugins.importexport.csv.noSeries', ['seriesPath' => $path]), $place);
        }

        return $series;
    }

    /**
     * E.g. "Ana Silva<ana@example.org>;Bo Chen". The first word is the given name, so "Silva, Ana" would be the wrong way round.
     * Without an address it is that of the press.
     *
     * @param  array<string, string>  $row
     */
    private function addAuthors(Publication $publication, array $row, Run $run, string $place): void
    {
        $role = $run->context->contributorRoles()->where('contributor_role_identifier', ContributorRoleType::Author)->orderBy('contributor_role_id')->first();

        foreach (preg_split('/\s*;\s*/', trim($row['authorString'], ' "'), flags: PREG_SPLIT_NO_EMPTY) as $author) {
            $isReadable = preg_match('/^(?<given>[^\s<>,]+)(?<family>[^<>,]*)(?:<\s*(?<email>[^<>\s]+)\s*>)?$/u', $author, $match, PREG_UNMATCHED_AS_NULL) === 1;

            if (! $isReadable || Validator::make($match, ['email' => ['nullable', 'email', 'max:90']])->fails()) {
                $run->report->warnIfDone(__('plugins.importexport.csv.invalidAuthor', ['author' => $author]), $place);

                continue;
            }

            $this->saveContributor->handle($publication, new Contributor, [
                'given_name' => [$row['locale'] => $match['given']],
                'family_name' => array_filter([$row['locale'] => trim($match['family'])]),
                'email' => $match['email'] ?? $run->context->contact_email,
                'role_ids' => $role === null ? [] : [$role->id],
            ], $run->user);
        }
    }

    /** @param array<string, string> $row */
    private function addFormat(Publication $publication, array $row, Run $run): void
    {
        $format = $this->saveFormat->handle($publication, new PublicationFormat, [
            'name' => [$row['locale'] => 'PDF'],
            'product_availability_code' => self::AVAILABLE,
            // There is nothing to read without a file.
            'is_available' => $row['filename'] !== '',
        ], $run->user);

        if ($row['year'] !== '') {
            $format->publicationDates()->save(new PublicationDate(['role' => self::PUBLICATION_DATE, 'date_format' => self::YEAR, 'date' => $row['year']]));
        }

        if ($row['doi'] !== '') {
            $format->doi()->associate($this->dois->create(new DoiSettings($run->context), $row['doi']))->save();
        }

        if ($row['filename'] !== '') {
            $this->addFile($publication->submission, $format, $row['filename'], $run);
        }
    }

    private function addFile(Submission $book, PublicationFormat $format, string $path, Run $run): void
    {
        // What is taken over is moved, and this one is not ours.
        $copy = $run->temporaryDirectory().'/'.basename($path);
        copy($path, $copy);

        $genres = $run->context->genres()->orderBy('seq')->orderBy('genre_id')->get();
        $genre = $genres->firstWhere('entry_key', 'MANUSCRIPT') ?? $genres->first();

        $this->addFile->handle($book, $this->uploads->fromDisk($copy, basename($path)), FileStage::Galley, $run->user, ['genre_id' => $genre?->id], $format);
    }
}
