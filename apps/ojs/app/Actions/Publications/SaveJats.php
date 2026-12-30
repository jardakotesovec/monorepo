<?php

namespace App\Actions\Publications;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Files\AddSubmissionFile;
use Pkp\Core\Actions\Files\ReviseSubmissionFile;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;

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
