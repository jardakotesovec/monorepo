<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Collection;
use Pkp\Core\Enums\EditorialTaskStatus;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Enums\TaskLogEvent;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Concerns\HasNotifications;
use Pkp\Core\Models\Concerns\HasSettings;

/**
 * A task or discussion of the people who work on a submission. The first
 * message is a note as well, the headnote.
 */
final class EditorialTask extends Model
{
    use HasFactory, HasNotifications, HasSettings;

    public $timestamps = true;

    protected $table = 'edit_tasks';

    protected $primaryKey = 'edit_task_id';

    /** The type of submissions. Nothing else has tasks. */
    protected $attributes = ['assoc_type' => 0x100009];

    protected function casts(): array
    {
        return [
            'type' => EditorialTaskType::class,
            'stage_id' => WorkflowStage::class,
            'seq' => 'float',
            'closed' => 'boolean',
            'date_due' => 'datetime',
            'date_started' => 'datetime',
            'date_closed' => 'datetime',
        ];
    }

    public static function fields(): array
    {
        return [];
    }

    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('closed', 0);
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'assoc_id');
    }

    /**
     * Null if the system created it, e.g. from a template.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    /** @return BelongsTo<EditorialTaskTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(EditorialTaskTemplate::class, 'edit_task_template_id');
    }

    /** @return HasMany<EditorialTaskParticipant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(EditorialTaskParticipant::class, 'edit_task_id');
    }

    /**
     * The headnote included.
     *
     * @return MorphMany<Note, $this>
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'owner', 'assoc_type', 'assoc_id')->orderBy('date_created')->orderBy('note_id');
    }

    /** @return MorphOne<Note, $this> */
    public function headnote(): MorphOne
    {
        return $this->morphOne(Note::class, 'owner', 'assoc_type', 'assoc_id')->where('is_headnote', true);
    }

    /** @return MorphOne<Note, $this> */
    public function latestNote(): MorphOne
    {
        return $this->morphOne(Note::class, 'owner', 'assoc_type', 'assoc_id')->latestOfMany('note_id');
    }

    /** @return MorphMany<EventLogEntry, $this> */
    public function eventLog(): MorphMany
    {
        return $this->morphMany(EventLogEntry::class, 'owner', 'assoc_type', 'assoc_id');
    }

    /** @return MorphOne<EventLogEntry, $this> */
    public function latestReply(): MorphOne
    {
        return $this->morphOne(EventLogEntry::class, 'owner', 'assoc_type', 'assoc_id')
            ->ofMany(['log_id' => 'max'], fn (Builder $entries) => $entries->where('event_type', TaskLogEvent::NotePosted));
    }

    /**
     * Anything but a reply.
     *
     * @return MorphOne<EventLogEntry, $this>
     */
    public function latestChange(): MorphOne
    {
        return $this->morphOne(EventLogEntry::class, 'owner', 'assoc_type', 'assoc_id')
            ->ofMany(['log_id' => 'max'], fn (Builder $entries) => $entries->where('event_type', '!=', TaskLogEvent::NotePosted));
    }

    /** @return Collection<int, EventLogEntry> the news: a reply of the last days and what has changed otherwise */
    public function latestEvents(): Collection
    {
        [$reply, $change] = [$this->latestReply, $this->latestChange];
        $isNews = $change === null || $reply?->date_logged->isAfter(now()->subDays(7));

        return collect([$isNews ? $reply : null, $change])->filter()->values();
    }

    /** The day itself still counts. */
    public function isOverdue(): bool
    {
        return ! $this->closed && $this->type === EditorialTaskType::Task && $this->date_due !== null && $this->date_due < today();
    }

    /** A discussion is in progress from the start. */
    public function status(): EditorialTaskStatus
    {
        return match (true) {
            $this->closed => EditorialTaskStatus::Closed,
            $this->type === EditorialTaskType::Discussion, $this->date_started !== null => EditorialTaskStatus::InProgress,
            default => EditorialTaskStatus::Pending,
        };
    }
}
