<?php

namespace App\Actions\Participants;

use App\Enums\NotificationType;
use App\Enums\Role;
use App\Mail\Submissions\EditorAssigned;
use App\Models\AutomaticAssignment;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\Notifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Gives a new submission to the people who get every submission of its section
 * or categories, and tells its editors. If it has none, the managers are asked
 * to find one.
 */
final readonly class AssignAutomatically
{
    public function __construct(private AssignParticipant $assign, private AskForEditor $askForEditor, private Notifier $notifier) {}

    public function handle(Submission $submission): void
    {
        DB::transaction(function () use ($submission) {
            $assigned = $submission->stageAssignments()->get()->map(fn ($assignment) => "$assignment->user_id-$assignment->user_group_id");

            $this->prepared($submission)
                ->unique(fn (AutomaticAssignment $prepared) => "$prepared->user_id-$prepared->user_group_id")
                ->reject(fn (AutomaticAssignment $prepared) => $assigned->contains("$prepared->user_id-$prepared->user_group_id"))
                ->each(fn (AutomaticAssignment $prepared) => $this->assign->handle($submission, $prepared->user, $prepared->userGroup));

            $this->notify($submission);
        });
    }

    private function notify(Submission $submission): void
    {
        $journal = $submission->journal;
        // Whoever cannot sign in, or is no editor any more, takes care of nothing.
        $editors = User::query()
            ->whereIn('user_id', $submission->stageAssignments()->deciders($submission->stage_id)->select('user_id'))
            ->where('disabled', 0)
            ->get()
            ->filter(fn (User $user) => $user->accessTo($submission)->isAssignedAs(...Role::deciding()));

        if ($editors->isNotEmpty()) {
            $this->notifier->send(NotificationType::SubmissionSubmitted, $journal, $editors, $submission,
                mail: fn () => new EditorAssigned($submission));

            return;
        }

        $this->askForEditor->handle($submission);
    }

    /** @return Collection<int, AutomaticAssignment> those of people who still have the role */
    private function prepared(Submission $submission): Collection
    {
        $publication = $submission->currentPublication()->with('section', 'categories')->first();

        return collect([$publication?->section, ...$publication->categories ?? []])
            ->filter()
            ->flatMap(fn ($area) => $area->automaticEditors()
                ->whereHas('userGroup', fn (Builder $groups) => $groups->where('context_id', $submission->context_id))
                ->get());
    }
}
