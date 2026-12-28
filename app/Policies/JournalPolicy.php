<?php

namespace App\Policies;

use App\Access\JournalPermission as P;
use App\Extensions\Contracts\Report;
use App\Models\Journal;
use App\Models\Site;
use App\Models\User;
use App\Reports\Reports;
use Illuminate\Auth\Access\Response;

/** What may be done in a journal as a whole. See PermissionMatrix for who may do it. */
final class JournalPolicy
{
    /** Public information about a journal that is online; everything else is a permission. */
    public function view(?User $user, Journal $journal): bool
    {
        return $user === null
            ? $journal->enabled && ! $journal->restrict_site_access
            : $journal->enabled || $user->isSiteAdmin() || $user->accessIn($journal)->roles !== [];
    }

    /** COUNTER reports are open to everybody, unless the site or the journal wants to keep them. */
    public function viewCounterReports(?User $user, Journal $journal): bool
    {
        return $journal->hasPublicCounterReports()
            ? $this->view($user, $journal)
            : $user !== null && $user->accessIn($journal)->has(P::ViewCounterReports);
    }

    /** Everybody has a list: of the journals they work for. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isSiteAdmin();
    }

    /** Its address, its name and whether it is online. For the rest see manageSettings(). */
    public function update(User $user, Journal $journal): bool
    {
        return $user->isSiteAdmin();
    }

    public function delete(User $user, Journal $journal): bool
    {
        return $user->isSiteAdmin();
    }

    public function manageSettings(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(P::ManageSettings);
    }

    public function manageUsers(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(P::ManageUsers);
    }

    /** To everybody with a role. The site decides which journals may do this. */
    public function sendBulkEmail(User $user, Journal $journal): Response
    {
        return match (true) {
            ! $this->manageUsers($user, $journal) => Response::deny(),
            ! in_array($journal->id, Site::current()->enable_bulk_emails, true) => Response::deny(__('api.emails.403.disabled')),
            default => Response::allow(),
        };
    }

    public function viewUsers(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(P::ViewUsers);
    }

    public function manageIssues(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(P::ManageIssues);
    }

    public function manageAnnouncements(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(P::ManageAnnouncements);
    }

    public function manageDois(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(P::ManageDois);
    }

    public function moderateComments(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(P::ModerateComments);
    }

    public function importExport(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(P::ImportExport);
    }

    public function manageSubscriptions(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(P::ManageSubscriptions);
    }

    public function viewStatistics(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(P::ViewStatistics);
    }

    /** At least one of them. */
    public function viewReports(User $user, Journal $journal): bool
    {
        return app(Reports::class)->for($user, $journal) !== [];
    }

    public function viewReport(User $user, Journal $journal, Report $report): bool
    {
        return $user->accessIn($journal)->has($report->permission());
    }

    public function useEditorialTools(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(P::UseEditorialTools);
    }

    public function viewUnpublished(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(P::ViewUnpublished);
    }
}
