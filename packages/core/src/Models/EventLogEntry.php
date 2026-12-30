<?php

namespace Pkp\Core\Models;

use BackedEnum;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Pkp\Core\Activity\LogEvent;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\TaskLogEvent;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;

/**
 * An event in the history of a submission, a file or a task.
 *
 * `message` is a translation key that takes the fields as parameters, or a
 * finished text if `is_translated` is set. The fields name people, so hide them
 * from authors and reviewers who must not know each other.
 *
 * @property SubmissionLogEvent|TaskLogEvent|LogEvent|null $event_type null for types that are not in use any more
 */
final class EventLogEntry extends Model
{
    use HasFactory, HasSettings;

    public const CREATED_AT = 'date_logged';

    public const UPDATED_AT = null;

    public $timestamps = true;

    protected $table = 'event_log';

    protected $primaryKey = 'log_id';

    protected $attributes = ['is_translated' => false];

    protected function casts(): array
    {
        return [
            'date_logged' => 'datetime',
            'is_translated' => 'boolean',
        ];
    }

    public static function fields(): array
    {
        return array_map(fn (Field $field) => $field->readOnly(), [
            Field::integer('submission_id'),
            Field::enum('stage_id', WorkflowStage::class),

            // People
            Field::string('username'),
            Field::string('user_full_name')->localized(),
            Field::string('user_group_name')->localized(),
            Field::list('user_group_names')->localized(),

            // Files
            Field::integer('submission_file_id'),
            Field::integer('source_submission_file_id'),
            Field::integer('file_id'),
            Field::enum('file_stage', FileStage::class),
            Field::string('filename')->localized(),

            // Decisions
            Field::integer('editor_id'),
            Field::string('editor_name'),
            Field::string('decision'),

            // Emails
            Field::integer('sender_id'),
            Field::string('sender_name')->localized(),
            Field::integer('recipient_id'),
            Field::string('recipient_name'),
            Field::integer('recipient_count'),
            Field::string('subject'),

            // Reviews
            Field::integer('review_assignment_id'),
            Field::string('reviewer_name'),
            Field::integer('round'),
            Field::integer('review_round_id'),
            Field::integer('review_round_number'),
            Field::string('review_due_date')->description('Written out in the format of the journal.'),
            Field::integer('author_response_id'),

            // What was changed in a review
            Field::string('field_name_key')->description('Translation key of the changed field.'),
            Field::integer('reviewer_recommendation_old_id'),
            Field::integer('reviewer_recommendation_new_id'),
            Field::html('reviewer_comments_old'),
            Field::html('reviewer_comments_new'),
            Field::html('reviewer_old_competing_interests'),
            Field::html('reviewer_new_competing_interests'),
            Field::object('review_form_response_old'),
            Field::object('review_form_response_new'),

            // Tasks
            Field::enum('task_type', EditorialTaskType::class),
            Field::dateTime('task_date_due_old'),
            Field::dateTime('task_date_due_new'),
            Field::integer('task_owner_old_user_id'),
            Field::string('task_owner_old_username'),
            Field::integer('task_owner_new_user_id'),
            Field::string('task_owner_new_username'),
            Field::list('task_participants_modified_user_ids', ['integer']),
            Field::string('task_participants_modified_usernames')->localized(),

            Field::html('copyright_notice')->localized()->trusted()->description('The terms that the author agreed to.'),
            Field::string('contributor_name'),
            Field::string('reason')->description('Why something did not work, in plain words.'),
            Field::object('data')->description('Anything else, e.g. a list of changes. Texts and numbers in it are parameters of the message too.'),
        ]);
    }

    /**
     * The submission, submission file or task.
     *
     * @return MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo('owner', 'assoc_type', 'assoc_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The user as whom `user` was signed in.
     *
     * @return BelongsTo<User, $this>
     */
    public function impersonatedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonated_user_id');
    }

    /** The same number means different things for tasks and for submissions. */
    protected function eventType(): Attribute
    {
        return Attribute::make(
            get: fn (?int $value, array $attributes) => $value === null ? null : (
                Relation::getMorphedModel($attributes['assoc_type']) === EditorialTask::class
                    ? TaskLogEvent::tryFrom($value)
                    : SubmissionLogEvent::tryFrom($value) ?? $this->eventOfApplication($value)
            ),
            set: fn (BackedEnum|int|null $value) => $value instanceof BackedEnum ? $value->value : $value,
        )->withoutObjectCaching();
    }

    private function eventOfApplication(int $value): ?LogEvent
    {
        /** @var class-string<LogEvent>|null $events */
        $events = $this->getCasts()['event_type'] ?? null;

        return $events ? $events::tryFrom($value) : null;
    }
}
