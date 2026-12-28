<?php

namespace App\Http\Controllers\Api;

use App\Access\SubmissionPermission;
use App\Actions\Tasks\AddMessage;
use App\Actions\Tasks\ChangeTaskState;
use App\Actions\Tasks\CreateTask;
use App\Actions\Tasks\DeleteTask;
use App\Actions\Tasks\UpdateTask;
use App\Activity\LoggedFiles;
use App\Http\Requests\AddMessageRequest;
use App\Http\Requests\ListTasksRequest;
use App\Http\Requests\SaveTaskRequest;
use App\Http\Resources\ActivityResource;
use App\Http\Resources\TaskPersonResource;
use App\Http\Resources\TaskResource;
use App\Models\EditorialTask;
use App\Models\Journal;
use App\Models\Note;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Queries\SubmissionFileQuery;
use App\Tasks\TaskPeople;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Tasks and discussions of a submission. */
final class TaskController
{
    /** Those that the user may see, oldest first and without their messages. `?stage=review` */
    public function index(ListTasksRequest $request, Journal $journal, Submission $submission): JsonResponse
    {
        $user = $request->user();
        $access = $user->accessTo($submission);

        $tasks = $submission->tasks()
            ->when($request->stage(), fn (Builder $tasks, $stage) => $tasks->where('stage_id', $stage))
            // All where the user manages them, and one's own in the stages where the user can discuss.
            ->where(fn (Builder $tasks) => $tasks
                ->whereIn('stage_id', $access->stagesWith(SubmissionPermission::ManageDiscussions))
                ->orWhere(fn (Builder $tasks) => $tasks
                    ->whereIn('stage_id', $access->stagesWith(SubmissionPermission::Discuss))
                    ->whereHas('participants', fn (Builder $participants) => $participants->where('user_id', $user->id))))
            ->orderBy('seq')
            ->orderBy('edit_task_id')
            ->get();

        $people = new TaskPeople($submission, $user);
        $this->load($tasks, $submission);

        return response()->json(['data' => $tasks->map(fn (EditorialTask $task) => new TaskResource($task, $people))]);
    }

    /** With its messages. */
    public function show(Request $request, Journal $journal, Submission $submission, EditorialTask $task): TaskResource
    {
        $this->load(new Collection([$task]), $submission);
        $task->load(['notes.user', 'notes.files' => fn ($files) => $files->with(SubmissionFileQuery::relations())->orderBy('submission_file_id')]);
        $task->notes->each(fn (Note $note) => $note->files->each(fn (SubmissionFile $file) => $file->setRelation('submission', $submission)));

        return new TaskResource($task, new TaskPeople($submission, $request->user()));
    }

    public function store(SaveTaskRequest $request, Journal $journal, Submission $submission, CreateTask $create): JsonResponse
    {
        $task = $create->handle($submission, $request->stage(), $request->details(), $request->user());

        return $this->show($request, $journal, $submission, $task->refresh())->response()->setStatusCode(201);
    }

    /** With `text` the first message. Whoever is new in `participantIds` gets it by email. */
    public function update(SaveTaskRequest $request, Journal $journal, Submission $submission, EditorialTask $task, UpdateTask $update): TaskResource
    {
        $update->handle($task->setRelation('submission', $submission), $request->user(), ...$request->changesOfTask());

        return $this->show($request, $journal, $submission, $task->refresh());
    }

    public function destroy(Request $request, Journal $journal, Submission $submission, EditorialTask $task, DeleteTask $delete): Response
    {
        $delete->handle($task->setRelation('submission', $submission), $request->user());

        return response()->noContent();
    }

    public function start(Request $request, Journal $journal, Submission $submission, EditorialTask $task, ChangeTaskState $change): TaskResource
    {
        $change->start($task->setRelation('submission', $submission), $request->user());

        return $this->show($request, $journal, $submission, $task);
    }

    /** Done with it. It can still be read and answered. */
    public function close(Request $request, Journal $journal, Submission $submission, EditorialTask $task, ChangeTaskState $change): TaskResource
    {
        $change->close($task->setRelation('submission', $submission), $request->user());

        return $this->show($request, $journal, $submission, $task);
    }

    public function reopen(Request $request, Journal $journal, Submission $submission, EditorialTask $task, ChangeTaskState $change): TaskResource
    {
        $change->reopen($task->setRelation('submission', $submission), $request->user());

        return $this->show($request, $journal, $submission, $task);
    }

    /** What happened to it, newest first. */
    public function activity(Request $request, Journal $journal, Submission $submission, EditorialTask $task): AnonymousResourceCollection
    {
        $entries = $task->eventLog()->with(['user', 'impersonatedUser'])->orderByDesc('log_id')->get();
        LoggedFiles::load($entries, $request->user());

        return ActivityResource::collection($entries);
    }

    /** Answer. The others who take part are told. */
    public function addMessage(AddMessageRequest $request, Journal $journal, Submission $submission, EditorialTask $task, AddMessage $add): JsonResponse
    {
        $add->handle($task->setRelation('submission', $submission), $request->user(), $request->validated('text'), $request->files());

        return $this->show($request, $journal, $submission, $task->refresh())->response()->setStatusCode(201);
    }

    public function destroyMessage(Request $request, Journal $journal, Submission $submission, EditorialTask $task, Note $note, DeleteTask $delete): Response
    {
        $delete->message($task->setRelation('submission', $submission), $note, $request->user());

        return response()->noContent();
    }

    /** Whom the user can add to a task in this stage, the user first: `?stage=review` */
    public function candidates(ListTasksRequest $request, Journal $journal, Submission $submission): JsonResponse
    {
        $people = new TaskPeople($submission, $request->user());
        $stage = $request->stage() ?? $submission->stage_id->configured();

        abort_unless($request->user()->accessTo($submission)->has(SubmissionPermission::Discuss, $stage), 403);

        return response()->json(['data' => $people->candidates($stage)
            ->sortBy(fn (User $user) => $user->name(), SORT_NATURAL | SORT_FLAG_CASE)
            ->sortByDesc(fn (User $user) => $user->is($request->user()))
            ->values()
            ->map(fn (User $user) => new TaskPersonResource($user, $people, $stage))]);
    }

    /** @param Collection<int, EditorialTask> $tasks */
    private function load(Collection $tasks, Submission $submission): void
    {
        $tasks->load(['creator', 'starter', 'participants.user', 'headnote', 'latestReply', 'latestChange'])->loadCount('notes');
        $tasks->each->setRelation('submission', $submission);
    }
}
