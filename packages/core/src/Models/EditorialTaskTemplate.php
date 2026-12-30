<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\TaskDueInterval;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;

/**
 * A prepared task or discussion of a context. With `include` it is created by
 * itself when a submission enters the stage. `key` names the default templates.
 */
final class EditorialTaskTemplate extends Model
{
    use HasFactory, HasSettings;

    public $timestamps = true;

    protected $table = 'edit_task_templates';

    protected $primaryKey = 'edit_task_template_id';

    protected function casts(): array
    {
        return [
            'type' => EditorialTaskType::class,
            'stage_id' => WorkflowStage::class,
            'include' => 'boolean',
            'due_interval' => TaskDueInterval::class,
            'restrict_to_user_groups' => 'boolean',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('title')->localized()->rules('required', 'max:255'),
            Field::html('description')->localized()->description('First message of the task. May contain variables such as {$recipientName}.'),
        ];
    }

    /** What the people it is sent to are asked to do. It stays among their notifications until it is done. */
    public function request(): ?NotificationType
    {
        return match ($this->key) {
            'COPYEDIT_REQUEST' => NotificationType::CopyeditAssignment,
            'LAYOUT_REQUEST' => NotificationType::LayoutAssignment,
            'EDITOR_ASSIGN_SUBMISSION', 'EDITOR_ASSIGN_REVIEW', 'EDITOR_ASSIGN_PRODUCTION' => NotificationType::EditorAssigned,
            default => null,
        };
    }

    /** What whoever sends it has done. */
    public function completes(): ?NotificationType
    {
        return $this->key === 'LAYOUT_COMPLETE' ? NotificationType::LayoutAssignment : null;
    }

    /** @param iterable<int> $userGroupIds */
    #[Scope]
    protected function usableBy(Builder $query, iterable $userGroupIds): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('restrict_to_user_groups', false)
            ->orWhereHas('userGroups', fn (Builder $groups) => $groups->whereIn('user_groups.user_group_id', $userGroupIds)));
    }

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }

    /**
     * Who may use it, if `restrict_to_user_groups` is set.
     *
     * @return BelongsToMany<UserGroup, $this>
     */
    public function userGroups(): BelongsToMany
    {
        return $this->belongsToMany(UserGroup::class, 'edit_task_template_user_groups', 'edit_task_template_id', 'user_group_id');
    }

    /** @return HasMany<EditorialTask, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(EditorialTask::class, 'edit_task_template_id');
    }
}
