<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Activity\EventText;
use Pkp\Core\Enums\EditorialTaskStatus;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\EditorialTaskParticipant;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\User;
use Pkp\Core\Tasks\TaskPeople;

/**
 * A task or discussion. The messages are only in the answer for a single one.
 *
 * @mixin EditorialTask
 */
final class TaskResource extends Resource
{
    public function __construct(EditorialTask $resource, private readonly TaskPeople $people)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $responsible = $this->participants->first(fn (EditorialTaskParticipant $participant) => $participant->is_responsible);

        return [
            'id' => $this->id,
            'type' => $this->enum($this->type),
            'stage' => $this->enum($this->stage_id),
            'status' => $this->status()->value,
            'isOverdue' => $this->isOverdue(),
            'title' => $this->title,
            'dueDate' => $this->date_due?->toDateString(),
            'createdAt' => $this->created_at?->toIso8601String(),
            'startedAt' => $this->date_started?->toIso8601String(),
            'closedAt' => $this->date_closed?->toIso8601String(),
            // Null: the system.
            'creator' => $this->person($this->creator),
            'starter' => $this->person($this->starter),
            'responsibleId' => $responsible?->user_id,
            'participants' => $this->participants->map(fn (EditorialTaskParticipant $participant) => new TaskPersonResource($participant->user, $this->people, $this->stage_id)),
            /** @var int */
            'messageCount' => $this->notes_count,
            // A new reply and the latest change.
            'latestEvents' => $this->resource->latestEvents()->map(fn (EventLogEntry $entry) => [
                'type' => $this->enum($entry->event_type),
                'occurredAt' => $entry->date_logged->toIso8601String(),
                'text' => app(EventText::class)->of($entry),
            ]),
            'messages' => $this->whenLoaded('notes', fn () => $this->notes->map(fn ($note) => new TaskMessageResource($note, $this->resource))),
            'can' => $this->abilities(),
        ];
    }

    /** @return array<string, bool> what is possible now */
    private function abilities(): array
    {
        $can = fn (string $ability) => Gate::allows($ability, $this->resource);
        $status = $this->status();

        return [
            'update' => $status !== EditorialTaskStatus::Closed && $can('update'),
            'updateText' => $status !== EditorialTaskStatus::Closed && $can('updateText'),
            'delete' => $can('delete'),
            'start' => $status === EditorialTaskStatus::Pending && $can('update'),
            'close' => $status !== EditorialTaskStatus::Closed && $can('update'),
            'reopen' => $status === EditorialTaskStatus::Closed && $can('reopen'),
            'reply' => $can('reply'),
            'viewHistory' => $can('update'),
        ];
    }

    /** @return array{id: int, name: string, username: string}|null */
    private function person(?User $user): ?array
    {
        return $user ? ['id' => $user->id, 'name' => $user->name(), 'username' => $user->username] : null;
    }
}
