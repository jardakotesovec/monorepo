<?php

namespace Pkp\Core\Actions\Tasks;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Actions\Files\AddSubmissionFile;
use Pkp\Core\Actions\Files\CopySubmissionFile;
use Pkp\Core\Actions\Files\CreateSubmissionFile;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\TaskLogEvent;
use Pkp\Core\Files\FileName;
use Pkp\Core\Files\StoredFiles;
use Pkp\Core\Mail\Submissions\TaskNotice;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Tasks\TaskHistory;

/** Adds a message to a task or discussion and tells the others who take part. */
final readonly class AddMessage
{
    public function __construct(
        private AddSubmissionFile $addFile,
        private CopySubmissionFile $copyFile,
        private CreateSubmissionFile $createFile,
        private StoredFiles $stored,
        private TaskHistory $history,
        private Notifier $notifier,
    ) {}

    /** @param list<TemporaryFile|SubmissionFile> $files files of the submission are copied */
    public function handle(EditorialTask $task, User $author, string $text, array $files = []): Note
    {
        return DB::transaction(function () use ($task, $author, $text, $files) {
            $note = $task->notes()->create(['user_id' => $author->id, 'contents' => $text, 'is_headnote' => false]);
            $note->setRelation('user', $author);

            $this->attach($task, $note, $files, $author);
            $this->history->record($task, TaskLogEvent::NotePosted, $author);
            $this->tell($task, $note, $this->people($task)->except([$author->id]), NotificationType::TaskActivity);

            return $note;
        });
    }

    /** @param list<TemporaryFile|SubmissionFile|LibraryFile> $files */
    public function attach(EditorialTask $task, Note $note, array $files, User $actor): void
    {
        foreach ($files as $file) {
            $attached = match (true) {
                $file instanceof TemporaryFile => $this->addFile->handle($task->submission, $file, FileStage::Discussion, $actor, owner: $note),
                $file instanceof LibraryFile => $this->createFile->handle($task->submission, $this->stored->copyOf($file, $task->submission), FileStage::Discussion, $actor, [
                    'name' => [$task->submission->locale => $file->downloadName()],
                    'uploader_user_id' => $actor->id,
                ], $note),
                default => $this->copy($task, $note, $file, $actor),
            };

            $this->history->record($task, TaskLogEvent::FileUploaded, $actor, ['filename' => $attached->name, 'submission_file_id' => $attached->id]);
        }
    }

    /** @param Collection<int, User> $users those who do not work on the submission any more are left out */
    public function tell(EditorialTask $task, Note $note, Collection $users, NotificationType $type): void
    {
        $users = $users->filter(fn (User $user) => $user->accessTo($task->submission)->has(SubmissionPermission::Discuss, $task->stage_id));
        $files = $note->files()->with('file')->orderBy('submission_file_id')->get();

        $this->notifier->send($type, $task->submission->context, $users, $task, mail: function (User $reader) use ($task, $note, $files) {
            $mail = new TaskNotice($task)->readBy($reader)->sentBy($note->user)->written($task->title, $note->contents);

            foreach ($files as $file) {
                $mail->attachStored($file->file->path, FileName::forDownload((string) $file->name, $file->file->path), $file->file->mimetype);
            }

            return $mail;
        });
    }

    /** The name of a file can tell who wrote or reviewed. If it must not tell one of the readers, the copy gets another one. */
    private function copy(EditorialTask $task, Note $note, SubmissionFile $file, User $actor): SubmissionFile
    {
        $file->setRelation('submission', $task->submission);

        foreach ($this->people($task) as $reader) {
            $rules = $reader->fileRulesFor($task->submission);

            if ($rules->isAnonymous($file)) {
                return $this->createFile->handle($task->submission, $file->file, FileStage::Discussion, $actor, [
                    'name' => [$task->submission->locale => $rules->nameFor($file)],
                    'genre_id' => $file->genre_id,
                    'uploader_user_id' => $actor->id,
                    'source_submission_file_id' => $file->id,
                ], $note);
            }
        }

        return $this->copyFile->handle($file, FileStage::Discussion, $actor, $note);
    }

    /**
     * Somebody new reads the earlier messages too. Copies of files that would
     * tell them who wrote or reviewed get another name, also in the history.
     *
     * @param  Collection<int, User>  $newcomers
     */
    public function hideNamesFrom(EditorialTask $task, Collection $newcomers): void
    {
        $copies = SubmissionFile::query()
            ->where('file_stage', FileStage::Discussion)
            ->whereIn('assoc_id', $task->notes()->select('note_id'))
            ->whereNotNull('source_submission_file_id')
            ->get();
        $sources = SubmissionFile::query()->with('genre')->findMany($copies->pluck('source_submission_file_id'))->keyBy('submission_file_id');

        foreach ($copies as $copy) {
            $source = $sources->get($copy->source_submission_file_id)?->setRelation('submission', $task->submission);
            $reader = $source ? $newcomers->first(fn (User $user) => $user->fileRulesFor($task->submission)->isAnonymous($source)) : null;

            if ($source === null || $reader === null) {
                continue;
            }

            $name = [$task->submission->locale => $reader->fileRulesFor($task->submission)->nameFor($source)];
            $copy->update(['name' => $name]);
            $task->eventLog()->where('event_type', TaskLogEvent::FileUploaded)->get()
                ->filter(fn (EventLogEntry $entry) => (int) $entry->submission_file_id === $copy->id)
                ->each(fn (EventLogEntry $entry) => $entry->update(['filename' => $name]));
        }
    }

    /** @return Collection<int, User> by id */
    private function people(EditorialTask $task): Collection
    {
        return User::query()->whereIn('user_id', $task->participants()->select('user_id'))->get()->keyBy('user_id');
    }
}
