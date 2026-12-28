<?php

namespace App\Access;

/** What a role allows in the whole journal. Granted in PermissionMatrix. */
enum JournalPermission: string
{
    /** Configuration: journal, website, workflow and distribution settings, plugins, payments. */
    case ManageSettings = 'manageSettings';

    /** Accounts, roles, invitations and messages to users. */
    case ManageUsers = 'manageUsers';

    /** Find users and see who they are, e.g. to assign them. */
    case ViewUsers = 'viewUsers';

    /** Issues and their galleys, table of contents. */
    case ManageIssues = 'manageIssues';

    case ManageAnnouncements = 'manageAnnouncements';

    case ManageDois = 'manageDois';

    case ModerateComments = 'moderateComments';

    case ImportExport = 'importExport';

    /** Subscriptions, subscription types and payments received. */
    case ManageSubscriptions = 'manageSubscriptions';

    /** Institutions whose readers are recognised, for subscriptions and statistics. */
    case ManageInstitutions = 'manageInstitutions';

    /** Statistics and reports of the whole journal. */
    case ViewStatistics = 'viewStatistics';

    /** Reports for libraries (COUNTER) while the journal or the site keeps them. Otherwise they are for everybody. */
    case ViewCounterReports = 'viewCounterReports';

    /** Editorial tools that are not bound to one submission. */
    case UseEditorialTools = 'useEditorialTools';

    /** Sign in as another user, within the limits of UserPolicy. */
    case Impersonate = 'impersonate';

    /** Read what is not public yet: previews of articles, a journal that is offline. For unpublished issues see IssuePolicy. */
    case ViewUnpublished = 'viewUnpublished';

    /** Submission permissions of the role apply to every submission, assigned or not. */
    case AccessAllSubmissions = 'accessAllSubmissions';
}
