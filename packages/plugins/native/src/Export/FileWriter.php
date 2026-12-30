<?php

namespace NativeXml\Export;

use NativeXml\Format;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\SubmissionFileRevision;

/** Writes the files of a work with all their revisions. */
final readonly class FileWriter
{
    /** @return list<int> ids of the files that are in the file now */
    public function write(Writer $writer, Submission $submission, string $place): array
    {
        $written = [];

        // What a dependent file belongs to has to be there first.
        $files = $submission->files->sortBy(fn (SubmissionFile $file) => [$file->file_stage === FileStage::Dependent, $file->id]);

        foreach ($files as $file) {
            $stage = array_search($file->file_stage, Format::FILE_STAGES, true);
            $isOrphan = $file->file_stage === FileStage::Dependent && ! in_array((int) $file->assoc_id, $written, true);

            if ($stage === false || $isOrphan) {
                $writer->report->warning(__('plugins.importexport.native.error.submissionFileSkipped', ['id' => "$file->id ($file->name)"]), $place);
            } elseif ($this->writeFile($writer, $file, $stage, $place)) {
                $written[] = $file->id;
            }
        }

        return $written;
    }

    private function writeFile(Writer $writer, SubmissionFile $file, string $stage, string $place): bool
    {
        $revisions = $this->revisions($writer, $file, $place);

        if ($revisions === []) {
            $writer->report->warning(__('plugins.importexport.native.error.submissionFileWithoutRevision', ['id' => "$file->id ($file->name)"]), $place);

            return false;
        }

        $values = [];

        foreach (Format::FILE_VALUES as $attribute => $name) {
            $values[$name] = filled($file->$attribute) ? $file->$attribute : null;
        }

        $writer->xml->open('submission_file', [
            'id' => $file->id,
            'created_at' => $file->created_at->format('Y-m-d'),
            'updated_at' => $file->updated_at->format('Y-m-d'),
            'file_id' => array_last($revisions)->id,
            'stage' => $stage,
            'viewable' => $file->viewable ? 'true' : 'false',
            'genre' => $file->genre?->name->best($file->submission->context->primary_locale),
            'source_submission_file_id' => $file->source_submission_file_id,
            'uploader' => $file->uploader?->username,
            // Of the files of publication formats.
            'sales_type' => $file->sales_type,
            'direct_sales_price' => $file->direct_sales_price,
            ...$values,
        ]);
        $writer->publicIdentifiers($file->publisher_id, $file->getRelationValue('doi'));
        $writer->furtherIdentifiers($file);

        foreach (Format::FILE_TEXTS as $attribute => $name) {
            $writer->xml->localized($name, $file->$attribute);
        }

        if ($file->name->isEmpty()) {
            $writer->xml->leaf('name', basename((string) $file->file->path), ['locale' => $file->submission->locale]);
        }

        if ($file->file_stage === FileStage::Dependent) {
            $writer->xml->open('submission_file_ref', ['id' => $file->assoc_id])->close();
        }

        foreach ($revisions as $revision) {
            $this->writeRevision($writer, $revision);
        }

        $writer->xml->close();

        return true;
    }

    /** @return list<StoredFile> the oldest first and the present one last, only those that are there */
    private function revisions(Writer $writer, SubmissionFile $file, string $place): array
    {
        return $file->revisions
            ->sortBy(fn (SubmissionFileRevision $revision) => [$revision->file_id === $file->file_id, $revision->id])
            ->map(fn (SubmissionFileRevision $revision) => $revision->file)
            ->filter(function (?StoredFile $stored) use ($writer, $file, $place) {
                if ($stored !== null && $writer->files->exists($stored->path)) {
                    return true;
                }

                $writer->report->warning(__('plugins.importexport.native.error.submissionFileRevisionMissing', [
                    'revision' => $stored?->id, 'id' => "$file->id ($file->name)", 'path' => $stored?->path,
                ]), $place);

                return false;
            })
            ->values()->all();
    }

    private function writeRevision(Writer $writer, StoredFile $stored): void
    {
        $writer->xml->open('file', [
            'id' => $stored->id,
            'filesize' => $writer->files->size($stored->path),
            'extension' => pathinfo($stored->path, PATHINFO_EXTENSION),
        ]);

        $writer->embeds
            ? $writer->embed($writer->files->readStream($stored->path))
            : $writer->xml->open('href', ['src' => $stored->path, 'mime_type' => $stored->mimetype])->close();

        $writer->xml->close();
    }
}
