<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Files\FileOwners;
use Pkp\Core\Files\StoredFiles;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Support\Localized;

/**
 * Load SubmissionFileQuery::relations() before. What could tell a reviewer who
 * wrote the submission, or an author who reviewed it, is left out.
 *
 * @mixin SubmissionFile
 */
final class SubmissionFileResource extends Resource
{
    protected array $abilities = ['update', 'revise', 'delete', 'copy', 'viewHistory'];

    public function toArray(Request $request): array
    {
        $rules = $request->user()->fileRulesFor($this->submission);
        $fields = $this->fields();

        if ($rules->isAnonymous($this->resource)) {
            $fields = [
                ...array_map(fn (mixed $value) => $value instanceof Localized ? new Localized : null, $fields),
                'name' => new Localized([$this->submission->locale => $rules->nameFor($this->resource)]),
            ];
        }

        return [
            'id' => $this->id,
            'submissionId' => $this->submission_id,
            'fileStage' => $this->enum($this->file_stage),
            // What it is attached to
            'reviewRoundId' => $this->reviewRounds->first()?->id,
            'reviewAssignmentId' => $this->ownerId(FileStage::ReviewAttachment),
            FileOwners::representationId() => $this->ownerId(FileStage::Galley),
            'publicationId' => $this->ownerId(FileStage::Media, FileStage::Jats, FileStage::BodyText),
            'noteId' => $this->ownerId(FileStage::Discussion, FileStage::Note),
            'parentFileId' => $this->ownerId(FileStage::Dependent),
            'sourceFileId' => $this->source_submission_file_id,
            ...$fields,
            'genreId' => $this->genre_id,
            'genre' => $this->genre ? [
                'id' => $this->genre->id,
                'name' => $this->genre->name,
                'category' => $this->enum($this->genre->category),
                'isDependent' => $this->genre->dependent,
                'isSupplementary' => $this->genre->supplementary,
                'supportsFileVariants' => $this->genre->supports_file_variants,
            ] : null,
            'variantType' => $this->enum($this->variant_type),
            'variantGroupId' => $this->variant_group_id,
            // An attachment of a review that the editor shares with the authors.
            'isSharedWithAuthors' => (bool) $this->viewable,
            'supportsDependentFiles' => $this->resource->supportsDependentFiles(),
            'fileId' => $this->file_id,
            'mimeType' => $this->file->mimetype,
            // In bytes. Only for pictures and videos, whose size matters to readers.
            'size' => $this->when($this->file_stage === FileStage::Media, fn () => app(StoredFiles::class)->size($this->file)),
            'uploader' => $this->uploader && $rules->showsUploader($this->resource)
                ? ['id' => $this->uploader->id, 'name' => $this->uploader->name()]
                : null,
            'createdAt' => $this->created_at->toIso8601String(),
            'updatedAt' => $this->updated_at->toIso8601String(),
            'url' => route('api.contexts.submissions.files.content', [$request->route('context'), $this->submission_id, $this->id]),
            ...$this->can(),
        ];
    }

    private function ownerId(FileStage ...$stages): ?int
    {
        return in_array($this->file_stage, $stages, true) ? $this->assoc_id : null;
    }
}
