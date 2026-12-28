<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\WorkflowStage;
use App\Fields\Field;
use App\Models\Concerns\HasSettings;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * A role as people see it, e.g. "Copyeditor". Its `role_id` says what it is
 * able to do. `context_id` is null only for the site administrators.
 */
final class UserGroup extends Model
{
    use HasFactory, HasSettings;

    protected $primaryKey = 'user_group_id';

    protected function casts(): array
    {
        return [
            'role_id' => Role::class,
            'is_default' => 'boolean',
            'permit_self_registration' => 'boolean',
            'permit_metadata_edit' => 'boolean',
            'permit_settings' => 'boolean',
            'masthead' => 'boolean',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('name')->localized()->rules('required', 'max:255'),
            Field::string('name_plural')->localized()->rules('max:255'),
            Field::string('abbreviation')->storedAs('abbrev')->localized()->rules('max:255'),
            Field::string('name_locale_key')->hidden(),
            Field::string('abbrev_locale_key')->hidden(),
            Field::boolean('recommend_only')->default(false),
        ];
    }

    /** Groups that people may join on their own, in journals that accept registrations. */
    #[Scope]
    protected function openToEverybody(Builder $query): void
    {
        $query
            ->where('permit_self_registration', true)
            // Whatever the setting says, nobody becomes an editor on their own.
            ->whereIn('role_id', array_filter(Role::cases(), fn (Role $role) => $role->allowsSelfRegistration()))
            ->whereIn('context_id', Journal::query()->acceptsRegistrations()->select('journal_id'));
    }

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }

    /** @return HasMany<UserGroupStage, $this> */
    public function stages(): HasMany
    {
        return $this->hasMany(UserGroupStage::class, 'user_group_id');
    }

    /**
     * Those that can be configured, in their order.
     *
     * @return Collection<int, WorkflowStage>
     */
    public function workflowStages(): Collection
    {
        return $this->stages->pluck('stage_id')
            ->filter(fn (WorkflowStage $stage) => $stage->configured() === $stage)
            ->sortBy(fn (WorkflowStage $stage) => $stage->value)
            ->values();
    }

    /** @return HasMany<AutomaticAssignment, $this> */
    public function automaticAssignments(): HasMany
    {
        return $this->hasMany(AutomaticAssignment::class, 'user_group_id');
    }

    /**
     * Templates that are restricted to this and maybe other groups.
     *
     * @return BelongsToMany<EditorialTaskTemplate, $this>
     */
    public function taskTemplates(): BelongsToMany
    {
        return $this->belongsToMany(EditorialTaskTemplate::class, 'edit_task_template_user_groups', 'user_group_id', 'edit_task_template_id');
    }

    /** @return HasMany<UserGroupMembership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(UserGroupMembership::class, 'user_group_id');
    }
}
