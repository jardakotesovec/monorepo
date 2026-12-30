<?php

namespace Pkp\Core\Policies;

use Illuminate\Auth\Access\Response;
use Pkp\Core\Access\ContextPermission as P;
use Pkp\Core\Extensions\Contracts\Report;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Reports\Reports;

/** What may be done in a context as a whole. See PermissionMatrix for who may do it. */
final class ContextPolicy
{
    /** Public information about a context that is online; everything else is a permission. */
    public function view(?User $user, Context $context): bool
    {
        return $user === null
            ? $context->enabled && ! $context->restrict_site_access
            : $context->enabled || $user->isSiteAdmin() || $user->accessIn($context)->roles !== [];
    }

    /** COUNTER reports are open to everybody, unless the site or the context wants to keep them. */
    public function viewCounterReports(?User $user, Context $context): bool
    {
        return $context->hasPublicCounterReports()
            ? $this->view($user, $context)
            : $user !== null && $user->accessIn($context)->has(P::ViewCounterReports);
    }

    /** Everybody has a list: of the contexts they work for. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isSiteAdmin();
    }

    /** Its address, its name and whether it is online. For the rest see manageSettings(). */
    public function update(User $user, Context $context): bool
    {
        return $user->isSiteAdmin();
    }

    public function delete(User $user, Context $context): bool
    {
        return $user->isSiteAdmin();
    }

    public function manageSettings(User $user, Context $context): bool
    {
        return $user->accessIn($context)->has(P::ManageSettings);
    }

    public function manageUsers(User $user, Context $context): bool
    {
        return $user->accessIn($context)->has(P::ManageUsers);
    }

    /** To everybody with a role. The site decides which contexts may do this. */
    public function sendBulkEmail(User $user, Context $context): Response
    {
        return match (true) {
            ! $this->manageUsers($user, $context) => Response::deny(),
            ! in_array($context->id, Site::current()->enable_bulk_emails, true) => Response::deny(__('api.emails.403.disabled')),
            default => Response::allow(),
        };
    }

    public function viewUsers(User $user, Context $context): bool
    {
        return $user->accessIn($context)->has(P::ViewUsers);
    }

    public function manageAnnouncements(User $user, Context $context): bool
    {
        return $user->accessIn($context)->has(P::ManageAnnouncements);
    }

    public function manageDois(User $user, Context $context): bool
    {
        return $user->accessIn($context)->has(P::ManageDois);
    }

    public function moderateComments(User $user, Context $context): bool
    {
        return $user->accessIn($context)->has(P::ModerateComments);
    }

    public function importExport(User $user, Context $context): bool
    {
        return $user->accessIn($context)->has(P::ImportExport);
    }

    public function viewStatistics(User $user, Context $context): bool
    {
        return $user->accessIn($context)->has(P::ViewStatistics);
    }

    /** At least one of them. */
    public function viewReports(User $user, Context $context): bool
    {
        return app(Reports::class)->for($user, $context) !== [];
    }

    public function viewReport(User $user, Context $context, Report $report): bool
    {
        return $user->accessIn($context)->has($report->permission());
    }

    public function useEditorialTools(User $user, Context $context): bool
    {
        return $user->accessIn($context)->has(P::UseEditorialTools);
    }

    public function viewUnpublished(User $user, Context $context): bool
    {
        return $user->accessIn($context)->has(P::ViewUnpublished);
    }
}
