<?php

namespace Pkp\Core\Submissions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;

/** Whether, where and as what a user can make a submission to a context. */
final class StartOptions
{
    /** @var Collection<int, UserGroup> */
    private Collection $groups {
        get => $this->groups ??= $this->loadGroups();
    }

    /** @var Collection<int, Section> */
    private Collection $sections {
        get => $this->sections ??= $this->loadSections();
    }

    public function __construct(private readonly Context $context, private readonly User $user) {}

    /** Why the user cannot submit at all, or null. */
    public function obstacle(): ?StateConflict
    {
        $contact = ['name' => $this->context->contact_name, 'email' => $this->context->contact_email];

        return match (true) {
            $this->context->disable_submissions => new StateConflict('submissions_closed', $this->user->can('manageSettings', $this->context)
                // They can open it again.
                ? __('manager.setup.disableSubmissions.notAccepting')
                : __('author.submit.notAccepting')),
            $this->groups->isEmpty() => new StateConflict('not_an_author', __('submission.wizard.notAllowed.description', $contact)),
            Section::isRequired() && $this->sections->isEmpty() => new StateConflict('no_open_section', __('submission.wizard.noSectionAllowed.description', $contact)),
            default => null,
        };
    }

    /**
     * The roles the user can submit in, authors first. Somebody without one
     * becomes an author, if the context lets people do that by themselves.
     *
     * @return Collection<int, UserGroup>
     */
    public function userGroups(): Collection
    {
        return $this->groups;
    }

    /** @return Collection<int, Section> that take submissions from this user */
    public function sections(): Collection
    {
        return $this->sections;
    }

    /** @return Collection<int, UserGroup> */
    private function loadGroups(): Collection
    {
        $own = $this->context->userGroups()
            ->whereIn('role_id', [Role::Author, Role::Manager])
            ->whereHas('memberships', fn (Builder $memberships) => $memberships->active()->where('user_id', $this->user->id))
            ->with('stages')
            ->orderBy('user_group_id')
            ->get()
            ->sortByDesc(fn (UserGroup $group) => $group->role_id === Role::Author)
            ->values();
        $inStage = $own->filter(fn (UserGroup $group) => $group->stages->contains('stage_id', WorkflowStage::first()))->values();
        // Managers reach every stage, also if their role is not configured for one.
        $possible = $inStage->isNotEmpty() ? $inStage : $own->where('role_id', Role::Manager)->values();

        return $possible->isNotEmpty() ? $possible : $this->context->userGroups()
            ->whereHas('stages', fn (Builder $stages) => $stages->where('stage_id', WorkflowStage::first()))
            ->where('role_id', Role::Author)
            ->where('permit_self_registration', 1)
            ->orderBy('user_group_id')
            ->limit(1)
            ->get();
    }

    /** @return Collection<int, Section> */
    private function loadSections(): Collection
    {
        $access = $this->user->accessIn($this->context);
        $isEditor = $access->isSiteAdmin || $access->hasRole(Role::Manager) || $access->hasRole(Role::SectionEditor);

        return $this->context->sections()->active()
            ->when(! $isEditor, fn (Builder $sections) => $sections->where('editor_restricted', 0))
            ->orderBy('seq')->orderBy(Section::keyName())
            ->get();
    }
}
