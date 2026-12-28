<?php

namespace App\Actions\Publications;

use App\Actions\Files\AddSubmissionFile;
use App\Actions\Files\ReviseSubmissionFile;
use App\Enums\FileStage;
use App\Models\Publication;
use App\Models\SubmissionFile;
use App\Models\TemporaryFile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Gives a version its JATS XML. There is one file, a new upload is its next revision. */
final readonly class SaveJats
{
    public function __construct(private AddSubmissionFile $add, private ReviseSubmissionFile $revise, private MarkPublicationChanged $mark) {}

    public function handle(Publication $publication, TemporaryFile $upload, User $actor): void
    {
        DB::transaction(function () use ($publication, $upload, $actor) {
            $file = self::fileOf($publication);

            $file === null
                ? $this->add->handle($publication->submission, $upload, FileStage::Jats, $actor, owner: $publication)
                : $this->revise->handle($file, $upload, $actor);

            $this->mark->handle($publication, $actor, isMetadata: false);
        });
    }

    public static function fileOf(Publication $publication): ?SubmissionFile
    {
        return $publication->files()->where('file_stage', FileStage::Jats)->latest('submission_file_id')->first()
            ?->setRelation('submission', $publication->submission);
    }
}
