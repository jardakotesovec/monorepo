<?php

namespace App\Actions\Tasks;

use App\Actions\Files\DeleteSubmissionFile;
use App\Enums\FileStage;
use App\Models\EditorialTask;
use App\Models\Note;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Notifications\Notifier;
use Illuminate\Support\Facades\DB;

/** Deletes a task or discussion, or one message of it, with the files. */
final readonly class DeleteTask
{
    public function __construct(private DeleteSubmissionFile $deleteFile, private Notifier $notifier) {}

    public function handle(EditorialTask $task, User $actor): void
    {
        DB::transaction(function () use ($task, $actor) {
            $task->notes()->get()->each(fn (Note $note) => $this->message($task, $note, $actor));
            $task->eventLog()->delete();
            $this->notifier->clear($task);
            $task->delete();
        });
    }

    public function message(EditorialTask $task, Note $note, User $actor): void
    {
        DB::transaction(function () use ($task, $note, $actor) {
            $note->files()->where('file_stage', FileStage::Discussion)->get()
                ->each(fn (SubmissionFile $file) => $this->deleteFile->handle($file->setRelation('submission', $task->submission), $actor));
            $note->delete();
        });
    }
}
