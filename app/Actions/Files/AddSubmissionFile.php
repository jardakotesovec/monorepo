<?php

namespace App\Actions\Files;

use App\Enums\FileStage;
use App\Files\StoredFiles;
use App\Models\Model;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\TemporaryFile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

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
