<?php

namespace Pkp\Core\Policies;

use Illuminate\Auth\Access\Response;
use Pkp\Core\Decisions\DecisionKind;
use Pkp\Core\Decisions\DecisionOptions;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

final class DecisionPolicy
{
    /** Authors find what was decided. What was recommended, and by whom, is for the editors who decide. */
    public function viewAny(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->isEditorial() || $user->accessTo($submission)->isAuthor();
    }

    /** Without a type: any decision or recommendation. */
    public function create(User $user, Submission $submission, ?DecisionKind $type = null): Response
    {
        $allowed = DecisionOptions::allowed($user, $submission);

        return match (true) {
            $type === null ? $allowed !== [] : in_array($type, $allowed, true) => Response::allow(),
            $allowed !== [] => Response::deny(__('editor.submission.workflowDecision.disallowedDecision')),
            $user->accessIn($submission->context_id)->hasRole(...Role::deciding())
                && ! $user->accessTo($submission)->isAssignedAs(...Role::deciding()) => Response::deny(__('editor.submission.workflowDecision.noUnassignedDecisions')),
            default => Response::deny(__('user.authorization.roleBasedAccessDenied')),
        };
    }
}
