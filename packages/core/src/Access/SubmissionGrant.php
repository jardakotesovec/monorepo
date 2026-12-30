<?php

namespace Pkp\Core\Access;

use BackedEnum;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;

/** One reason why a user has access to a submission, and what it allows. */
final readonly class SubmissionGrant
{
    /**
     * @param  list<WorkflowStage>  $stages
     * @param  list<BackedEnum>  $permissions
     */
    public function __construct(
        public Role $role,
        public array $stages,
        public array $permissions,
        /** Given by the role alone, without being assigned to the submission. */
        public bool $implicit = false,
    ) {}

    public function allows(BackedEnum $permission, ?WorkflowStage $stage): bool
    {
        return in_array($permission, $this->permissions, true)
            && ($stage === null || in_array($stage->configured(), $this->stages, true));
    }
}
