<?php

namespace Pkp\Core\Actions\Tasks;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Files\DeleteSubmissionFile;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;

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
