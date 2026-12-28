<?php

namespace App\Actions\Publications;

use App\Actions\Files\DeleteSubmissionFile;
use App\Models\Galley;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Deletes a galley with its file. Other versions that show the same file keep it. */
final readonly class DeleteGalley
{
    public function __construct(private DeleteSubmissionFile $deleteFile) {}

    public function handle(Galley $galley, ?User $actor): void
    {
        DB::transaction(function () use ($galley, $actor) {
            $file = $galley->submissionFile;
            $galley->delete();

            if ($file === null) {
                return;
            }

            $other = $file->galleys()->orderByDesc('publication_id')->first();

            if ($other === null) {
                $this->deleteFile->handle($file, $actor);
            } elseif ($file->assoc_id === $galley->id) {
                $file->owner()->associate($other)->save();
            }
        });
    }
}
