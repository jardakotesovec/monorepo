<?php

namespace Pkp\Core\Actions\Files;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Files\StoredFiles;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;

/** Gives a submission a file that was uploaded. */
final readonly class AddSubmissionFile
{
    public function __construct(private StoredFiles $stored, private CreateSubmissionFile $create) {}

    /**
     * @param  array<string, mixed>  $attributes  the file keeps the name of the upload if there is no `name`
     * @param  Model|null  $owner  what the file is attached to, see FileStage::ownerClass()
     */
    public function handle(Submission $submission, TemporaryFile $upload, FileStage $stage, ?User $actor, array $attributes = [], ?Model $owner = null): SubmissionFile
    {
        return DB::transaction(fn () => $this->create->handle($submission, $this->stored->add($upload, $submission), $stage, $actor, [
            'uploader_user_id' => $actor?->id,
            ...$attributes,
            'name' => [$submission->locale => $upload->original_file_name, ...$attributes['name'] ?? []],
        ], $owner));
    }
}
