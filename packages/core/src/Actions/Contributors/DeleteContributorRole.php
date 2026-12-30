<?php

namespace Pkp\Core\Actions\Contributors;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\ContributorRole;

/** Only while no contributor has it. Every context keeps a role for authors. */
final readonly class DeleteContributorRole
{
    public function handle(ContributorRole $role): void
    {
        DB::transaction(function () use ($role) {
            // Two at once cannot delete the last two, and nobody gets the role meanwhile.
            $kept = ContributorRole::query()->toBase()
                ->where('context_id', $role->context_id)
                ->where('contributor_role_identifier', $role->contributor_role_identifier)
                ->orderBy('contributor_role_id')
                ->lockForUpdate()
                ->pluck('contributor_role_id');

            if ($role->contributors()->exists()) {
                throw new StateConflict('contributor_role_in_use', __('manager.contributorRoles.error.delete.inUse'));
            }

            if ($role->contributor_role_identifier === ContributorRoleType::Author && $kept->count() < 2) {
                throw new StateConflict('last_author_role', __('api.contributorRole.400.errorDeletingAuthorRole'));
            }

            $role->delete();
        });
    }
}
