# What OPS does differently from 3.6

Taken from the complete list, where every thing that 3.6 does has an answer. What is equal or only better is not in this copy.

## U03 User profile (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFU-080 | Roles · reviewer-role self-registration checkboxes, one per reviewer group · guard {if $userGroup->permitSelfRegistration} | different: left out, because nobody reviews on a server | `ServerDefinition`; opened on both sides: `user/profile` |
| ROUTE-028 | User page base. Ops: index, authorizationDenied. Subclassed by app UserHandler in all three (ROUTE-052/071/087). | different: `user/authorizationDenied` is gone, a page that somebody may not see says so itself | opened on both sides as manager and author; `Tests\Feature\Site\ErrorPageTest` for the shared code |
| ROUTE-087 | Extends PKPUserHandler (ROUTE-028); overrides incomplete-setup check; no new ops. | different: `user/authorizationDenied` is gone, a page that somebody may not see says so itself | opened on both sides as manager and author; `Tests\Feature\Site\ErrorPageTest` for the shared code |

## U04 ORCID integration (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFM-117 | Users & roles · ORCID settings form (context-level ORCID API config + Save). | different: without the email that is sent when a preprint is accepted, which a server never does | opened on both sides as manager and saved: "Users & Roles", tab "ORCID", [ops 311](../decisions/ops.md) |
| AFFU-099 | ORCID inline · button "Authorise" (orcid.authorise) + unauthenticated-icon link to $orcid · guard {if $orcid && !$orcidAuthenticated} · runs openORCID() (ORCID… | different: the page itself goes to ORCID and comes back, there is no small window | opened on both sides as author with ORCID switched on: `user/profile`; `Tests\Feature\Orcid\OrcidSignInTest` for the shared code, [U04](../../refactor/parity/U04.md) |
| AFFU-100 | ORCID inline · button "Connect" (orcid.connect) · guard {else} (no unauthenticated orcid) · same openORCID() OAuth popup | different: the page itself goes to ORCID and comes back, there is no small window | opened on both sides as author with ORCID switched on: `user/profile`; `Tests\Feature\Orcid\OrcidSignInTest` for the shared code, [U04](../../refactor/parity/U04.md) |
| AFFU-101 | ORCID inline · link to page=orcid op=about · onclick="return openORCID();" intercepts and opens the OAuth popup instead | different: the page itself goes to ORCID and comes back, there is no small window | opened on both sides as author with ORCID switched on: `user/profile`; `Tests\Feature\Orcid\OrcidSignInTest` for the shared code, [U04](../../refactor/parity/U04.md) |
| AFFU-103 | ORCID inline · hidden orcid input + connect button rendered inline · guard {if $targetOp eq 'register'}; in profile mode JS instead hides identityForm's input[… | different: the page itself goes to ORCID and comes back, there is no small window | opened on both sides as author with ORCID switched on: `user/profile`; `Tests\Feature\Orcid\OrcidSignInTest` for the shared code, [U04](../../refactor/parity/U04.md) |
| AFFU-107 | FieldOrcid · button "Delete" · confirm dialog deleteOrcid, on Yes POSTs orcid/deleteForAuthor/{authorId} · v-if="hasOrcid", :is-disabled="isButtonDisabled" | different: in the menu of the contributor, not in the form | done as manager with ORCID switched on: "Request ORCID verification", then "Resend Verification Email"; `Tests\Feature\Orcid\OrcidRequestTest` for the shared code, [U04](../../refactor/parity/U04.md) |
| AFFU-108 | FieldOrcid · button "Request verification" · confirm dialog sendAuthorEmail, on Yes POSTs orcid/requestAuthorVerification/{authorId} (defers via currentValue='… | different: in the menu of the contributor, not in the form | done as manager with ORCID switched on: "Request ORCID verification", then "Resend Verification Email"; `Tests\Feature\Orcid\OrcidRequestTest` for the shared code, [U04](../../refactor/parity/U04.md) |
| AFFU-109 | FieldOrcid · link-style "Resend" button · reopens send-email dialog · v-if="!hasOrcid && verificationRequested" | different: in the menu of the contributor, not in the form | done as manager with ORCID switched on: "Request ORCID verification", then "Resend Verification Email"; `Tests\Feature\Orcid\OrcidRequestTest` for the shared code, [U04](../../refactor/parity/U04.md) |
| AFFW-502 | Reviewers table · row action "Send review to ORCID" · confirm dialog → ORCID deposit (guard: reviewAssignment.reviewerHasOrcid && pkp.const.REVIEW_ASSIGNMENT_S… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| PLUG-021 | generic; ORCID Profile integration (OrcidProfilePlugin); settings form (classes/form/OrcidProfileSettingsForm.php); lazy-load (OJS/OMP carry ORCID in core, onl… | different: left out, because OPS 3.6 does not bring the plugin any more, ORCID is built in | [U04](../../refactor/parity/U04.md) |

## U05 Notifications center & email preferences (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFU-093 | Notifications · "Enable these types of notifications" checkbox (notification.allow), one per notification type · unchecking blocks the type | different: one choice for each kind instead of two boxes | [log 22](../../refactor/decisions/log.md); opened on both sides as manager and author: `user/profile`, tab "Notifications"; `Tests\Feature\Accounts\OwnAccountTest` for the shared code |
| AFFU-094 | Notifications · "Send me an email" checkbox (notification.email), one per type · JS-disabled when its allow-pair is unchecked | different: one choice for each kind instead of two boxes | [log 22](../../refactor/decisions/log.md); opened on both sides as manager and author: `user/profile`, tab "Notifications"; `Tests\Feature\Accounts\OwnAccountTest` for the shared code |
| AFFU-095 | Notifications · privacy link + button "Save" · submits to saveNotificationSettings | different: one choice for each kind instead of two boxes | [log 22](../../refactor/decisions/log.md); opened on both sides as manager and author: `user/profile`, tab "Notifications"; `Tests\Feature\Accounts\OwnAccountTest` for the shared code |
| AFFU-117 | Notification options · JS config fragment only (fetchNotificationUrl, requestOptions JSON) — zero visible controls | different: left out, because the pages ask the API for messages | `runtime.js` |
| AFFU-118 | Email unsubscribe · one checkbox per email setting (foreach $emailSettings), checked by default | different: only the kind of the email is ticked, the others stay as they are | the link of an email was followed and sent on the running server; `Tests\Feature\Notifications\UnsubscribeTest` for the shared code, [U05](../../refactor/parity/U05.md) |
| NOTIF-001 | Trivial success toast type; value 0x0000001; mgr refs: PKPNotificationManager, PKPNotificationOperationManager (47 referencing files total). | different: a message on the screen, which is not stored | opened on both sides: every form that was saved in this list |
| NOTIF-002 | Trivial warning toast type; value 0x0000002; mgr refs: PKPNotificationManager (4 referencing files). | different: a message on the screen or beside the field, which is not stored | `Tests\Feature\Api\DocumentTest` for the shared code, `ChecksApplication::test_odd_values_are_refused_with_a_message` |
| NOTIF-003 | Trivial error toast type; value 0x0000003; mgr refs: PKPNotificationManager (28 referencing files). | different: a message on the screen, which is not stored | opened on both sides: every form that was saved in this list |
| NOTIF-004 | Forbidden-action type; value 0x0000004; mgr refs: PKPNotificationManager (1 referencing file). | different: a message on the screen or beside the field, which is not stored | `Tests\Feature\Api\DocumentTest` for the shared code, `ChecksApplication::test_odd_values_are_refused_with_a_message` |
| NOTIF-005 | Information type; value 0x0000005; mgr refs: PKPNotificationManager (1 referencing file). | different: a message on the screen, which is not stored | opened on both sides: every form that was saved in this list |
| NOTIF-006 | Help type; value 0x0000006; mgr refs: PKPNotificationManager (1 referencing file). | different: a message on the screen or beside the field, which is not stored | `Tests\Feature\Api\DocumentTest` for the shared code, `ChecksApplication::test_odd_values_are_refused_with_a_message` |
| NOTIF-007 | Form validation error type; value 0x0000007; mgr refs: PKPNotificationManager (2 referencing files). | different: a message on the screen or beside the field, which is not stored | `Tests\Feature\Api\DocumentTest` for the shared code, `ChecksApplication::test_odd_values_are_refused_with_a_message` |
| ROUTE-020 | In-app notification fetch + email unsubscribe. Ops: fetchNotification, unsubscribe. | different: `fetchNotification` is left out, because messages are not stored. The links in emails work | the link of an email was followed and sent on the running server; `Tests\Feature\Notifications\UnsubscribeTest` for the shared code, [U05](../../refactor/parity/U05.md) |

## U06 User invitations (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFM-100 | Users & roles · pending invitation row · Edit invitation (confirm dialog then wizard). | different: "Edit Invitation" sends a new one that takes the place of the old one | `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-122 | Accept invitation · mounts Vue AcceptInvitationPage with steps/invitationId/invitationKey props (backend layout) · | different: one page made by the server, not a wizard with steps | the link of the email was followed on the running server and an account made; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-126 | Accept-invitation wizard · step tabs · clicking a started step opens it via store.openStep · | different: one page made by the server, not a wizard with steps | the link of the email was followed on the running server and an account made; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-127 | Accept-invitation wizard · Cancel button · confirm dialog with acceptInvitation.cancelInvite.button (redirect away) / userInvitation.cancel.goBack (close) · | different: one page made by the server, not a wizard with steps | the link of the email was followed on the running server and an account made; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-128 | Accept-invitation wizard · Back button · v-if="!store.isOnFirstStep" · | different: one page made by the server, not a wizard with steps | the link of the email was followed on the running server and an account made; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-129 | Accept-invitation wizard · Continue/Accept primary button · label is server-provided currentStep.nextButtonLabel · v-if="store.currentStep.id !== 'verifyOrcid'… | different: one page made by the server, not a wizard with steps | the link of the email was followed on the running server and an account made; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-130 | Accept invitation · "Verify ORCID" button · opens ORCID OAuth popup (props.orcidOAuthUrl) · | different: on the page that follows, for who has none yet | `Tests\Feature\Orcid\OrcidSignInTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-131 | Accept invitation · "Skip ORCID verification" button · advances via store.openStep · | different: nothing to skip, because it is a choice and no step | [U06](../../refactor/parity/U06.md) |
| AFFU-136 | Accept-invitation review · Edit user-details button · shown in v-else branch of v-if="store.userId != null" (new users only) · | different: one page made by the server, not a wizard with steps | the link of the email was followed on the running server and an account made; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-137 | Accept-invitation review · read-only summaries (username, ORCID, user-details display, roles table) · display-only · | different: one page made by the server, not a wizard with steps | the link of the email was followed on the running server and an account made; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| VUE-001 | Accept-invitation flow (roles, account details, ORCID verify) mounted from lib/pkp invitation/acceptInvitation.tpl · | different: one page made by the server, not a wizard with steps | the link of the email was followed on the running server and an account made; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |

## U07 Journal identity & about pages (P06, P10, P43)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| NEW-017 | The masthead made from the roles can be switched off, and reviewers on it switched on (enableEnrollmentMasthead, enableEnrollmentMastheadReviewers) | different: without the box for reviewers, whom a server does not have | [ops 46](../decisions/ops.md) |

## U08 Navigation menus & site chrome (P43)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFR-006 | Header · OPS fallback primary menu: Announcements link ({if $enableAnnouncements}); About submenu → about, editorialMasthead, submissions, contact ({if mailing… | different: left out, because nothing in 3.6 uses this template | `primaryNavMenu.tpl`; a menu without entries is empty there too |

## U10 Appearance & theming (P06, P10, P43, P27)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| GRID-064 | Page-component AJAX handler (header widgets). No addRoleAssignment; op methods: tasks, css | different: the style sheet of the first look of 3.x is not needed, and tasks are in the API | `packages/default-theme`, [U10](../../refactor/parity/U10.md) |

## U12 Announcements (P43)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| NOTIF-008 | New announcement type; value 0x0000008; mgr refs: AnnouncementNotificationManager, NotificationManager (app), PKPNotificationManager (7 referencing files). | different: the email tells it, there is no second notice inside, content 23 | `Tests\Feature\Content\AnnouncementApiTest`, [U12](../../refactor/parity/U12.md) |

## U15 Search (P13, P20, P21)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| SET-054 | Search settings — keys: driver, search_index_name, opensearch_hosts, opensearch_username, opensearch_password, opensearch_ssl_verification, min_word_length, re… | different: the index is in the database and needs no settings. Another engine is a plugin with `SearchEngine`, chosen with `SEARCH_ENGINE`; there is none for OpenSearch | `packages/core/config/pkp.php`, [U15](../../refactor/parity/U15.md) |
| NEW-020 | opensearch_debug of the configuration | different: left out, because there is no engine for OpenSearch | [U15](../../refactor/parity/U15.md) |

## U20 Search-engine metadata & analytics (P13, P20, P21)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| PLUG-015 | generic; Google Analytics tracking code injection (GoogleAnalyticsPlugin); settings form (GoogleAnalyticsSettingsForm); lazy-load, no install default declared | different: readers are asked before they are counted, unless a setting says otherwise | `GoogleAnalyticsTest` in `packages/plugins` |

## U21 Submission wizard (P07, P08, P15)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-068 | Legacy submissions list panel · "New submission" button (pre-dashboard surface) | different: the lists of 3.6 before the dashboard are gone, the dashboard has the button | with the scripts and tests of OJS, [U21](../../refactor/parity/U21.md) |
| AFFW-083 | Wizard · files section (guard: v-else-if="section.type === 'files'") | different: authors of a server upload galleys, not files | see AFFW-125 and AFFW-126 |
| AFFW-085 | Wizard · reviewer suggestions section (guard: v-else-if="section.type === 'reviewerSuggestions'") | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-119 | Wizard review step · Files panel · file links with genre badge, error notifications from errors.files | different: authors of a server upload galleys, not files | see AFFW-125 and AFFW-126 |
| AFFW-121 | Wizard review step · Reviewer suggestions panel · empty warning submission.wizard.noReviewerSuggestions (guard: v-if="!submission.reviewerSuggestions?.length ?… | different: left out, because nobody reviews on a server | `ServerDefinition` |

## U22 My Submissions (author dashboard) (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-040 | Dashboard (My Submissions) · "Submit revisions" action dashboard.submitRevisions with alert dashboard.revisionRequested | different: left out, because nobody reviews on a server | `ServerDefinition`; `SubmissionTest`: no lists of revisions |
| AFFW-048 | Dashboard (My Submissions) · open reviewers avatars dashboard.reviewersAssigned (guard: v-if="openReviewAssignements.length") | different: left out, because nobody reviews on a server | `ServerDefinition`; opened on both sides as author: `dashboard/mySubmissions` |
| AFFW-049 | Dashboard (My Submissions) · completed/total review counter | different: left out, because nobody reviews on a server | `ServerDefinition`; opened on both sides as author: `dashboard/mySubmissions` |

## U23 Submissions dashboard (editorial) (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-039 | Dashboard · "Assign reviewers" action dashboard.assignReviewers | different: left out, because nobody reviews on a server | `ServerDefinition`; opened on both sides as manager and moderator: `dashboard/editorial` |
| AFFW-042 | Dashboard · per-reviewer activity indicators (guard: v-if="reviewAssignments.length") | different: left out, because nobody reviews on a server | `ServerDefinition`; opened on both sides as manager and moderator: `dashboard/editorial` |
| AFFW-043 | Dashboard · reviewer indicator popover trigger | different: left out, because nobody reviews on a server | `ServerDefinition`; opened on both sides as manager and moderator: `dashboard/editorial` |
| AFFW-044 | Dashboard · popover action buttons (guards: v-if="textButton", v-if="primaryButton // negativeButton"), emit action | different: left out, because nobody reviews on a server | `ServerDefinition`; opened on both sides as manager and moderator: `dashboard/editorial` |
| AFFW-045 | Dashboard · popover actions map · RESEND_REVIEW_REQUEST, EDIT_DUE_DATE, VIEW_DETAILS, CANCEL_REVIEWER, UNASSIGN_REVIEWER, VIEW_RECOMMENDATION, VIEW_UNREAD_RECO… | different: left out, because nobody reviews on a server | `ServerDefinition`; opened on both sides as manager and moderator: `dashboard/editorial` |
| AFFW-046 | Dashboard · reviewer manager action handlers wired to popover, each refetches submissions | different: left out, because nobody reviews on a server | `ServerDefinition`; opened on both sides as manager and moderator: `dashboard/editorial` |
| AFFW-064 | Dashboard sidebar · attention-colored count badges for those view ids | different: left out, because nobody reviews on a server | `ServerDefinition`: only overdue reviews have that colour |
| JOB-011 | Queued — sends an editorial outstanding-tasks reminder email to one editor. | different: a server sends them too, every month to moderators for whom something waits | [ops 357](../decisions/ops.md); `ScheduleTest`, `MailTest` |
| JOB-046 | Scheduled — dispatches editorial-reminder email jobs; registered monthlyOn(1) (OJS + OMP Schedulers). | different: a server sends them too, every month to moderators for whom something waits | [ops 357](../decisions/ops.md); `ScheduleTest`, `MailTest` |
| ROUTE-007 | Legacy submissions page (dispatched by lib/pkp/pages/submissions/index.php). Role-assigned ops (admin/manager/sub-editor/author/reviewer/assistant): index, tas… | different: `submissions` leads to the dashboard. `submissions/tasks` is not found, 3.6 answers with an error | opened on both sides as manager and author; `ChecksApplication::test_addresses_of_version_3_lead_to_a_page` |

## U24 Workflow screen & stage access (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-246 | Workflow side menu · Workflow group (guard: dashboardPage === EDITORIAL_DASHBOARD) | different: authors have the group too, with the page "Production" for their discussions, see AFFW-279 | opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-279 | Workflow side menu · Discussions tab (OPS author list only) | different: the author has the page "Production" for them | opened on both sides as manager, moderator and author: a preprint that is new, declined and posted, [U24](../../refactor/parity/U24.md) |

## U25 Submission stage (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-286 | Submission stage (editorial) · Submission files panel | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md) |
| AFFW-287 | Submission stage (editorial) · Discussions panel | different: left out, because Production is the only stage of a server and has it | `ServerDefinition`; opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-288 | Submission stage (editorial) · Participants panel | different: left out, because Production is the only stage of a server and has it | `ServerDefinition`; opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-289 | Submission stage (editorial) · Reviewer suggestions panel (guard: pageInitConfig.publicationSettings.isReviewerSuggestionEnabled) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-290 | Submission stage (editorial) · Schedule For Publication primary button (OMP replaces this getter wholesale in workflowConfigEditorialOMP.js via deepMerge) | different: left out, because Production is the only stage of a server and has it | `ServerDefinition`; opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-291 | Submission stage (editorial) · Send to External Review (guard: isDecisionAvailable(submission, DECISION_EXTERNAL_REVIEW)) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-292 | Submission stage (editorial) · Skip Review (guard: isDecisionAvailable(submission, DECISION_SKIP_EXTERNAL_REVIEW)) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-293 | Submission stage (editorial) · Decline (guard: isDecisionAvailable(submission, DECISION_INITIAL_DECLINE)) | different: left out, because Production is the only stage of a server and has it | `ServerDefinition`; opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-294 | Submission stage (editorial) · Revert Decline (guard: isDecisionAvailable(submission, DECISION_REVERT_INITIAL_DECLINE)) | different: left out, because Production is the only stage of a server and has it | `ServerDefinition`; opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-295 | Submission stage (editorial) · Delete submission (guard: isDecisionAvailable(submission, DECISION_REVERT_INITIAL_DECLINE) && hasCurrentUserAtLeastOneAssignedRo… | different: left out, because Production is the only stage of a server and has it | `ServerDefinition`; opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-302 | Submission stage (author) · submission status panel (guard: hasSubmissionPassedStage(submission, WORKFLOW_STAGE_ID_SUBMISSION)) | different: left out, because Production is the only stage of a server and has it | `ServerDefinition`; opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-303 | Submission stage (author) · submission files + discussions panels | different: left out, because Production is the only stage of a server and has it | `ServerDefinition`; opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-706 | Author dashboard Submission tab · author submission files grid | different: left out, because a server has no files of the workflow, only galleys | `ServerDefinition`, [ops 350](../decisions/ops.md) |
| GRID-032 | Submission-stage files grid, author's submission details view. Ops: fetchGrid, fetchRow | different: left out, because a server has no files of the workflow, only galleys | `ServerDefinition`, [ops 350](../decisions/ops.md) |
| GRID-033 | Submission-stage files grid, editor's submission details view. Ops: fetchGrid, fetchRow | different: left out, because a server has no files of the workflow, only galleys | `ServerDefinition`, [ops 350](../decisions/ops.md) |

## U26 Review stage & rounds (P30)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-323 | External Review (editorial) · Revisions files panel | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-324 | External Review (editorial) · Editor review files panel | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-325 | External Review (editorial) · Reviewers panel | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-327 | External Review (editorial) · Discussions panel | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-328 | External Review (editorial) · Recommendations listing (guard: selectedReviewRound && selectedStage?.isCurrentUserDecidingEditor) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-329 | External Review (editorial) · Participants panel | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-330 | External Review (editorial) · Reviewer suggestions panel (guard: selectedReviewRound && publicationSettings.isReviewerSuggestionEnabled) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-332 | External Review (editorial) · Request Revisions (guard: isDecisionAvailable(submission, DECISION_RESUBMIT) // isDecisionAvailable(submission, DECISION_PENDING_… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-333 | External Review (editorial) · Accept Submission (guard: isDecisionAvailable(submission, DECISION_ACCEPT)) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-334 | External Review (editorial) · New Review Round (guard: isDecisionAvailable(submission, DECISION_NEW_EXTERNAL_ROUND)) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-335 | External Review (editorial) · Cancel Review Round (guard: isDecisionAvailable(submission, DECISION_CANCEL_REVIEW_ROUND)) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-336 | External Review (editorial) · Decline (guard: isDecisionAvailable(submission, DECISION_DECLINE)) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-337 | External Review (editorial) · Revert Decline (guard: isDecisionAvailable(submission, DECISION_REVERT_DECLINE)) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-338 | External Review (editorial) · Delete submission (guard: isDecisionAvailable(...DECISION_REVERT_DECLINE) && hasCurrentUserAtLeastOneAssignedRoleInAnyStage(submi… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-339 | External Review (editorial) · no actions (guard: !selectedReviewRound or selectedReviewRound.round < currentReviewRound.round) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-349 | Review stages · read-only recommendation list (guard: v-if="currentRecommendations") | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-350 | External Review (author) · Notifications/emails list panel | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-351 | External Review (author) · email subject link → opens LegacyAjax side modal authorDashboard/readSubmissionEmail (guard: v-if="emails?.length") | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-352 | External Review (author) · redacted reviewers panel (guard: getOpenAndCompletedReviewAssignmentsForRound(...).length) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-353 | External Review (author) · revisions files + discussions panels | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-355 | External Review (author) · Upload Revisions button (guard: selectedReviewRound.statusId ∈ [REVISIONS_REQUESTED, RESUBMIT_FOR_REVIEW, REVISIONS_SUBMITTED]) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-487 | Reviewers table · row primary "Read review" (author view) · opens AuthorReviewerGridHandler::readReview (guard: redactedForAuthors and status in COMPLETE/THANK… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-666 | Author workflow · read open review modal (no submit button); attachments grid via AuthorOpenReviewAttachmentsGridHandler | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-667 | Author read review · responses (guard: {if getReviewFormId()}{elseif $comments->getCount()} inside {if getDateCompleted()}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-701 | Author dashboard · editor-message link opening email modal (guard: {if $submissionEmails && $submissionEmails->count()}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-702 | Author dashboard · single email modal body (no controls) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-703 | Author dashboard review round · author reviewer grid (guard: {if $showReviewerGrid}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-704 | Author dashboard review round · review attachments + revisions grids (guard: {if $showReviewAttachments}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-010 | Review attachments grid, author view in open reviews. Ops: fetchGrid, fetchRow | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-011 | Review attachments grid, author view. Ops: fetchGrid, fetchRow | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-024 | Author view of their uploaded review-revision files. Ops: fetchGrid, fetchRow | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-025 | Editor's grid of files under review in the current round. Ops: fetchGrid, fetchRow, selectFiles | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-027 | Review file selection modal grid (choose files for review/next round). Ops: fetchGrid, fetchRow, fetchCategory, updateReviewFiles | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-029 | Workflow-page grid of author-uploaded revision files. Ops: fetchGrid, fetchRow, addFile | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-053 | Reviewer grid, author view in open reviews; subclass of PKPReviewerGridHandler (classes/). Ops: fetchGrid, fetchRow, readReview, reviewRead | different: left out, because nobody reviews on a server | `ServerDefinition` |
| NOTIF-029 | Review round status type; value 0x1000014; mgr refs: PKPNotificationManager (2 referencing files). | different: left out, because nobody reviews on a server | `ServerDefinition` |
| NOTIF-031 | Pending external-review revisions type; value 0x1000016; mgr refs: PendingRevisionsNotificationManager, PKPNotificationManager (6 referencing files). | different: left out, because nobody reviews on a server | `ServerDefinition` |
| SET-021 | Review Round — round of review assignments in the review stage (7 props). | different: left out, because nobody reviews on a server | `ServerDefinition` |

## U27 Reviewer assignment & management (P30)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-213 | Select Reviewer · submission author list (labels.submissionAuthorList) showing author — affiliations | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-214 | Select Reviewer · show all / show less authors toggle (guard: v-if="authorCount > 4", labels.showAll/labels.showLess) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-215 | Select Reviewer · reviewer list panel host | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-217 | Select Reviewer · reviewer name search | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-218 | Select Reviewer · filter sidebar toggle (icon Filter, :is-active="isSidebarVisible") | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-219 | Select Reviewer · filter sidebar controls emitting add-filter / update-filter / remove-filter | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-220 | Select Reviewer · pagination (guard: v-if="lastPage > 1") | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-221 | Select Reviewer item · Select/Reassign button · reassignLabel when assignedToLastRound else selectReviewerLabel (guard: v-if="canSelect") | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-222 | Select Reviewer item · expand/collapse reviewer details (listPanel__itemExpanded--reviewer) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-223 | Select Reviewer item · unlock warned assignment warnOnAssignmentUnlockLabel (guard: v-if="warnOnAssignment && !isWarningBypassed && !currentlyAssigned") | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-224 | Select Reviewer item · status badges and brief stats (guards: v-if="currentlyAssigned", v-else-if="assignedToLastRound", v-if="item.reviewerRating !== null &&… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-486 | Reviewers table · "Add reviewer" header button · opens legacy ReviewerGridHandler::showReviewerForm (guard: if (redactedForAuthors) return []) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-488 | Reviewers table · row primary "Send reminder" · legacy sendReminder modal (guard: status in RESPONSE_OVERDUE/REVIEW_OVERDUE) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-489 | Reviewers table · row primary "Thank reviewer" · legacy thank-reviewer modal (guard: statusId === REVIEW_ASSIGNMENT_STATUS_COMPLETE) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-490 | Reviewers table · row primary "Revert decision" · confirm dialog → revert consider (guard: statusId === COMPLETE or === THANKED) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-491 | Reviewers table · row primary "Read review" · ReviewerGridHandler::readReview modal (guard: statusId in RECEIVED/VIEWED) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-492 | Reviewers table · row action "Review details" · legacy review-details modal (guard: statusId !== REVIEW_ASSIGNMENT_STATUS_CANCELLED) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-493 | Reviewers table · row action "Email reviewer" · legacy email modal (guard: none — always pushed) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-494 | Reviewers table · row action "Resend request" · legacy resend-request modal (guard: statusId === REVIEW_ASSIGNMENT_STATUS_DECLINED) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-495 | Reviewers table · row action "Edit" · legacy edit-review modal (guard: statusId !== CANCELLED) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-496 | Reviewers table · row action "Cancel reviewer"/"Unassign reviewer" (warnable) · label+action swap on reviewAssignment.dateConfirmed (guard: statusId !== CANCEL… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-497 | Reviewers table · row action "Reinstate reviewer" · reinstate a cancelled assignment (guard: else branch of statusId !== CANCELLED) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-498 | Reviewers table · row action "History" · legacy reviewHistory modal (guard: none — always pushed) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-500 | Reviewers table · row action "Gossip" · legacy editorial-notes modal (guard: if (reviewAssignment.canGossip)) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-501 | Reviewers table · row action "Log response" · opens WorkflowLogResponseModal (guard: if (!reviewAssignment.dateConfirmed)) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-504 | Read-review modal · "Download" dropdown with 4 items (author-only PDF/XML, all-sections PDF/XML) · fetches export-pdf/export-xml and clicks a temp anchor | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-505 | Log-response side modal · PkpForm submit (buttons from componentForms.logResponseForm) · POSTs to reviews/{id}/{reviewAssignmentId}/confirmReview | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-506 | Confirm dialogs · "OK" / "Cancel" buttons · confirm or dismiss revert / ORCID deposit | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-621 | Add reviewer modal · reviewer-selection Vue list + row "Select reviewer" (guard whole block: {if !isset($reviewerId)}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-622 | Add reviewer modal · "Create New Reviewer" / "Enroll Existing User" link actions (guard: {if $action->getId() == 'advancedSearch'}{continue}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-623 | Add reviewer modal · "Select a different reviewer / Advanced search" link action next to selected reviewer name (guard: {if !isset($reviewerId)}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-624 | Add reviewer modal · "Add Reviewer" submit; hidden reviewerId; hidden reviewerSuggestionId (guard: {if $reviewerSuggestionId}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-625 | Add reviewer (default form) · Add Reviewer submit | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-626 | Create new reviewer · Add Reviewer submit | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-627 | Create new reviewer · back-links to other reviewer-selection modes (link actions) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-628 | Create new reviewer · "Suggest" username button (AJAX api.user.UserApiHandler::suggestUsername) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-629 | Create new reviewer · reviewer user-group select (guard: {if count($userGroups)>1}; {elseif count($userGroups)==1} renders hidden field) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-630 | Create new reviewer · "show on masthead" indicator checkbox | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-631 | Enroll existing user as reviewer · Add Reviewer submit | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-632 | Enroll existing user · user autocomplete search | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-633 | Enroll existing user · switch-mode link actions | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-634 | Add-reviewer forms footer · email-template chooser (guard: {if $hasCustomTemplates}; else hidden input template) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-635 | Add-reviewer forms footer · personal message to reviewer (rich text, email variables) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-636 | Add-reviewer forms footer · "Do not send email" checkbox | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-637 | Add-reviewer forms footer · response/review due date pickers | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-638 | Add-reviewer forms footer · review-type radio group (checked per {if $reviewMethod == $methodId}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-639 | Add-reviewer forms footer · public reviewer comments toggle | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-640 | Add-reviewer forms footer · review form chooser (guard: {if count($reviewForms)>0}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-641 | Add/edit reviewer · hidden inline warning shown by JS when no files selected | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-642 | Edit review modal · OK/Cancel saving review settings | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-643 | Edit review modal · due dates, review type, public visibility, review form (select guard: {if $reviewForms}{if count($reviewForms)>0}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-644 | Edit review modal · "restrict files" grid (LimitReviewFilesGridHandler) with per-row file checkboxes | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-645 | Thank reviewer modal · Thank Reviewer submit; message textarea; skipEmail checkbox | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-646 | Send review reminder modal · Send Reminder submit | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-647 | Send review reminder · email template chooser (guard: {if count($templates)}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-648 | Send review reminder · schedule readouts (guard: {if $reviewAssignment->getDateConfirmed()}{else}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-649 | Unassign/cancel reviewer modal · submit label switches on {if $dateConfirmed}; posts updateUnassignReviewer | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-650 | Unassign reviewer · message + skip-email controls | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-651 | Reinstate reviewer modal · Reinstate submit; message + skipEmail | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-652 | Resend review request modal · Resend submit; message, skipEmail, both due-date pickers | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-653 | Email reviewer modal · Send Email submit; subject + body required | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-654 | Reviewer notes (gossip) modal · OK/Cancel saving editor-only notes | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-655 | Read review modal (editor) · Confirm + Cancel | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-656 | Read review modal · Vue read-review body (review details/actions) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-657 | Read review modal · Export button toggling export-options dropdown (rendered by the Vue component) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-658 | Read review modal · competing interests display (guard: {if $reviewAssignment->getCompetingInterestsDeclared()}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-659 | Read review modal · review-form responses vs reviewer comments (guard: {if getReviewFormId()}{elseif $comments->getCount() // $commentsPrivate->getCount()}, al… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-660 | Read review modal · reviewer-files/attachments grid | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-661 | Read review modal · editor recommendation selector injected per app | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-662 | Read review modal · reviewer star rating radios (editor.review.rateReviewer) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-663 | Read review modal · hidden "no review files uploaded" warning | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-668 | Review download (print/export view) · read-only rendering of review form answers and comments | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-708 | Review history popover · per-date rows (guard: {if $date}) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-012 | Review attachments grid, editor view. Ops: fetchGrid, fetchRow | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-026 | Selectable list of round files used to limit a reviewer's file access. Ops: fetchGrid, fetchRow | different: left out, because nobody reviews on a server | `ServerDefinition` |
| JOB-012 | Queued — sends a review reminder email for one review assignment. | different: left out, because nobody reviews on a server | `ServerDefinition` |
| NOTIF-019 | Review assignment type; value 0x100000B; mgr refs: PKPNotificationManager (5 referencing files). | different: left out, because nobody reviews on a server | `ServerDefinition` |
| NOTIF-048 | Review assignment updated type; value 0x1000029; mgr refs: PKPNotificationManager (2 referencing files). | different: left out, because nobody reviews on a server | `ServerDefinition` |
| SET-020 | Review Assignment — reviewer's assignment to review a submission (43 props). | different: left out, because nobody reviews on a server | `ServerDefinition` |
| VUE-016 | Advanced reviewer-search surface hosted in legacy add-reviewer form (lib/pkp advancedSearchReviewerForm.tpl) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| VUE-046 | Review-round reviewers management (imported by all three WorkflowPage variants) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| VUE-067 | Reviewer response log side modal (ReviewerManager) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| VUE-068 | Read-review side modal (lib/pkp controllers/grid/users/reviewer/readReview.tpl) | different: left out, because nobody reviews on a server | `ServerDefinition` |

## U28 Reviewer's review (P30)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFU-197 | Review assignments list · Filter button · opens filters modal | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFU-198 | Review assignments list · search box · hidden when currentViewId.value === SEARCH_VIEW_ID (dashboardPageStore.js) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFU-199 | Review assignments list · active-filter chips with per-chip remove and clear-all/clear-search | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFU-200 | Review assignments list · column sort + pagination controls | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFU-201 | Review assignments list · row columns: submission id, localized publication title, activity status, action | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFU-202 | Review assignments list · activity-cell status alert selected by REVIEW_ASSIGNMENT_STATUS_* (keys dashboard.reviewAssignment.declined, submissions.incomplete,… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFU-203 | Review assignments list · row action button · labels dashboard.actions.respondToRequest (AWAITING_RESPONSE/RESPONSE_OVERDUE/REQUEST_RESEND), dashboard.actions.… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFU-204 | Review assignments list · bulk controls render empty on this view · guard bulkDeleteIsAvailableForUser returns true only for EDITORIAL_DASHBOARD (admin/manager… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFU-205 | One-click access · injects ReviewerAccessInvite URL into reviewer mailables · guard if (!$context->getData('reviewerAccessKeysEnabled')) return; | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFU-208 | One-click access · after decline confirmation redirects to login page · guard status !== InvitationStatus::DECLINED → 404 | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-029 | Dashboard (Review Assignments) · columns id/title/activity/actions — reviewer-view internals belong to AFFU, recorded for completeness | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-050 | Dashboard (Review Assignments) · reviewer-view cells — enumerated as existing, internals deferred to the AFFU sweep | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-057 | Dashboard · redirects to reviewer/submission/<id> | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-013 | Review attachments grid, reviewer view (upload during review). Ops: fetchGrid, fetchRow | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-028 | Reviewer's download grid of files to review. Ops: fetchGrid, fetchRow | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-063 | Read-only submission metadata modal (e.g. for reviewers). Op: display | different: left out, because nobody reviews on a server | `ServerDefinition` |
| NOTIF-013 | Reviewer comment type; value 0x1000003; mgr refs: NotificationManager (app), PKPNotificationManager (4 referencing files). | different: left out, because nobody reviews on a server | `ServerDefinition` |
| VUE-009 | Reviewer's completed-review submission view (lib/pkp reviewer/review/reviewStepHeader.tpl) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| VUE-076 | Reviewer's past review-round history side modal | different: left out, because nobody reviews on a server | `ServerDefinition` |

## U29 Review setup & review forms (P30)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-670 | Review form editor tabset (settings-side, reachable from workflow edge) · three tab anchors; edit tabs disabled via {if !$canEdit}disabled: [0,1]{/if}, presele… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-046 | Review form elements (questions) grid. Ops: fetchGrid, fetchRow, createReviewFormElement, editReviewFormElement, updateReviewFormElement, deleteReviewFormEleme… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-047 | Review forms settings grid. Ops: fetchGrid, fetchRow, createReviewForm, editReviewForm, updateReviewForm, copyReviewForm, activateReviewForm, deactivateReviewF… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-059 | Listbuilder for review-form element response items. Op method: fetch (plus inherited fetchRow, save from GRID-060) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| GRID-060 | Base class for settings listbuilders. Ops: fetch, fetchRow, save | different: left out, because nobody reviews on a server | `ServerDefinition` |
| JOB-054 | Scheduled — dispatches automated reviewer-reminder jobs; registered daily (OJS + OMP Schedulers). | different: left out, because nobody reviews on a server | `ServerDefinition` |
| VUE-047 | Reviewer recommendation options settings manager (SettingsPage; lib/pkp management/workflow.tpl) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| VUE-069 | Add/edit reviewer recommendation option side modal | different: left out, because nobody reviews on a server | `ServerDefinition` |

## U30 Author response to reviews (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-326 | External Review (editorial) · Author response request panel | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-354 | External Review (author) · author response panel (guard: selectedReviewRound?.isAuthorResponseRequested // statusId ∈ [REVIEW_ROUND_STATUS_ACCEPTED, REVIEW_ROU… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| ROUTE-023 | Request author response to a review (roles: manager/admin/sub-editor). Op: requestAuthorResponse. | different: left out, because nobody reviews on a server | `ServerDefinition` |
| VUE-008 | Author-facing review-round response request page (lib/pkp reviewResponse/requestAuthorResponse.tpl, ReviewResponseHandler) | different: left out, because nobody reviews on a server | `ServerDefinition` |

## U31 Reviewer suggestions (P30)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-157 | Reviewer suggestions panel · Add button (guard: v-if="publication.status !== getConstant('STATUS_PUBLISHED') && canEditPublication") | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-158 | Reviewer suggestions item · Edit (guard: same #item-actions v-if as above) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-159 | Reviewer suggestions item · Delete, warnable | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-160 | Reviewer suggestion add/edit side modal · emits updateForm / formSuccess | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-216 | Select Reviewer · reviewer-suggestions list (guard: v-if="suggestions.length > 0", item guard v-if="!item.approvedAt") | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-225 | Select Reviewer suggestion item · select button (guard: v-if="canSelect"), shows suggestionReason and currentlyAssignedLabel notice | different: left out, because nobody reviews on a server | `ServerDefinition` |
| VUE-099 | Add/edit reviewer suggestion side modal (ReviewerSuggestionsListPanel; submission wizard) | different: left out, because nobody reviews on a server | `ServerDefinition` |

## U32 Copyediting stage (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-356 | Copyediting (editorial) · notification panel (NOTIFICATION_TYPE_ASSIGN_COPYEDITOR, NOTIFICATION_TYPE_AWAITING_COPYEDITS) | different: left out, because a server has no copyediting | `ServerDefinition` |
| AFFW-357 | Copyediting (editorial) · Draft files panel | different: left out, because a server has no copyediting | `ServerDefinition` |
| AFFW-358 | Copyediting (editorial) · Discussions panel | different: left out, because a server has no copyediting | `ServerDefinition` |
| AFFW-359 | Copyediting (editorial) · Copyedited files panel | different: left out, because a server has no copyediting | `ServerDefinition` |
| AFFW-360 | Copyediting (editorial) · Participants panel | different: left out, because a server has no copyediting | `ServerDefinition` |
| AFFW-361 | Copyediting (editorial) · Send To Production (guard: isDecisionAvailable(submission, DECISION_SEND_TO_PRODUCTION)) | different: left out, because a server has no copyediting | `ServerDefinition` |
| AFFW-362 | Copyediting (editorial) · Back from Copyediting (guard: isDecisionAvailable(submission, DECISION_BACK_FROM_COPYEDITING)) | different: left out, because a server has no copyediting | `ServerDefinition` |
| AFFW-363 | Copyediting (author) · discussions + copyedited files panels | different: left out, because a server has no copyediting | `ServerDefinition` |
| AFFW-705 | Author dashboard Copyediting tab · copyedited files grid (guards: {if $submission->getData('stageId') >= WORKFLOW_STAGE_ID_EDITING} then {if $canAccessCopyedit… | different: left out, because a server has no copyediting | `ServerDefinition` |
| GRID-014 | Copyedited files grid on the copyediting stage. Ops: fetchGrid, fetchRow, selectFiles | different: left out, because a server has no copyediting | `ServerDefinition` |
| GRID-015 | Copyedited file selection modal grid. Ops: fetchGrid, fetchRow, fetchCategory, addFile, downloadFile, deleteFile, updateCopyeditFiles | different: left out, because a server has no copyediting | `ServerDefinition` |
| GRID-019 | Final draft files grid (files sent to copyediting from review). Ops: fetchGrid, fetchRow, selectFiles | different: left out, because a server has no copyediting | `ServerDefinition` |
| GRID-020 | Final draft file selection modal grid. Ops: fetchGrid, fetchRow, fetchCategory, addFile, downloadFile, deleteFile, updateFinalDraftFiles | different: left out, because a server has no copyediting | `ServerDefinition` |
| NOTIF-032 | Copyedit assignment type; value 0x1000017; mgr refs: PKPNotificationManager (2 referencing files). | different: left out, because a server has no copyediting | `ServerDefinition` |
| NOTIF-042 | Assign copyeditor prompt type; value 0x1000023; mgr refs: PKPEditingProductionStatusNotificationManager, PKPNotificationManager (9 referencing files). | different: left out, because a server has no copyediting | `ServerDefinition` |
| NOTIF-043 | Awaiting copyedits status type; value 0x1000024; mgr refs: PKPEditingProductionStatusNotificationManager, PKPNotificationManager (9 referencing files). | different: left out, because a server has no copyediting | `ServerDefinition` |

## U33 Production stage (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-243 | Workflow actions · "Change decision" link that reveals wrapped action items (guard: !isActionsShowed && showChangeDecision; component registered only in Workfl… | different: left out, because nobody reviews on a server, only its decisions can be changed | `ServerDefinition` |
| GRID-022 | Production-ready files grid (copyedited files entering production). Ops: fetchGrid, fetchRow, addFile, downloadFile, deleteFile | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md) |
| GRID-023 | Editor's proof file selection modal grid. Ops: fetchGrid, fetchRow, fetchCategory, addFile, downloadFile, deleteFile, updateProofFiles | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md) |
| NOTIF-033 | Layout assignment type; value 0x1000019; mgr refs: NotificationManager (app), PKPNotificationManager (3 referencing files). | different: left out, because nothing in 3.6 sends it | `NotificationType` |
| NOTIF-034 | Index assignment type; value 0x100001A; mgr refs: NotificationManager (app), PKPNotificationManager (3 referencing files). | different: left out, because nothing in 3.6 sends it | `NotificationType` |
| NOTIF-044 | Awaiting representations (galleys/formats) status type; value 0x1000025; mgr refs: PKPEditingProductionStatusNotificationManager, PKPNotificationManager (9 ref… | different: left out, because a server has no layout editors, and OPS 3.6 never shows it | `ServerDefinition`; opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| NOTIF-045 | Assign production user prompt type; value 0x1000026; mgr refs: PKPEditingProductionStatusNotificationManager, PKPNotificationManager (8 referencing files). | different: left out, because a server has no layout editors, and OPS 3.6 never shows it | `ServerDefinition`; opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |

## U34 Editorial decision recording (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-167 | Decision wizard · promote-files step · per-list file checkboxes (guard: v-else-if="step.type === 'promoteFiles'") | different: left out, because a server has no files of the workflow, only galleys | `ServerDefinition`, [ops 350](../decisions/ops.md) |
| AFFW-178 | Decision wizard · PUT {submissionApiUrl}/files/<id>/copy?stageId= for each selected promote-file | different: left out, because a server has no files of the workflow, only galleys | `ServerDefinition`, [ops 350](../decisions/ops.md) |
| AFFW-200 | Attach from file stage · stage switcher dropdown (guard: v-if="fileStages.length > 1") | different: left out, because a server has no files of the workflow, only galleys | "Attach Files" has "Upload" and "Library": done on both sides as manager: decline and revert, with the email; `Tests\Feature\Workflow\DecisionApiTest` for the shared code, [ops 350](../decisions/ops.md) |
| AFFW-201 | Attach from file stage · per-file checkbox list | different: left out, because a server has no files of the workflow, only galleys | "Attach Files" has "Upload" and "Library": done on both sides as manager: decline and revert, with the email; `Tests\Feature\Workflow\DecisionApiTest` for the shared code, [ops 350](../decisions/ops.md) |
| AFFW-202 | Attach from file stage · Back link + Attach selected (guard: :is-disabled="!selected.length") | different: left out, because a server has no files of the workflow, only galleys | "Attach Files" has "Upload" and "Library": done on both sides as manager: decline and revert, with the email; `Tests\Feature\Workflow\DecisionApiTest` for the shared code, [ops 350](../decisions/ops.md) |
| AFFW-204 | Attach review files · items labelled reviewerName — name, common.noItemsFound when empty | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-208 | Attach from workflow stage · stage select | different: left out, because a server has no files of the workflow, only galleys | "Attach Files" has "Upload" and "Library": done on both sides as manager: decline and revert, with the email; `Tests\Feature\Workflow\DecisionApiTest` for the shared code, [ops 350](../decisions/ops.md) |
| AFFW-209 | Attach from workflow stage · per-namespace file managers (guard: v-if="selectedStage && fileManagerUploadNamespaces[selectedStage]") | different: left out, because a server has no files of the workflow, only galleys | "Attach Files" has "Upload" and "Library": done on both sides as manager: decline and revert, with the email; `Tests\Feature\Workflow\DecisionApiTest` for the shared code, [ops 350](../decisions/ops.md) |
| AFFW-210 | Attach from workflow stage · Back / Attach selected (guard: :is-disabled="!selectedFiles?.length") | different: left out, because a server has no files of the workflow, only galleys | "Attach Files" has "Upload" and "Library": done on both sides as manager: decline and revert, with the email; `Tests\Feature\Workflow\DecisionApiTest` for the shared code, [ops 350](../decisions/ops.md) |
| AFFW-211 | Attach from workflow stage · stage options and namespace resolution | different: left out, because a server has no files of the workflow, only galleys | "Attach Files" has "Upload" and "Library": done on both sides as manager: decline and revert, with the email; `Tests\Feature\Workflow\DecisionApiTest` for the shared code, [ops 350](../decisions/ops.md) |
| AFFW-331 | External Review (editorial) · Recommend-only control block (guard: selectedStage.currentUserCanRecommendOnly) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-340 | External/Internal Review · "Change decision" link revealing recommendation buttons (guard: isDecidingEditorAssigned && !showRecommendationActions) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-341 | External/Internal Review · no-deciding-editor notice (guard: !isDecidingEditorAssigned) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-342 | External Review · Recommend Revisions (guard: stageId === WORKFLOW_STAGE_ID_EXTERNAL_REVIEW) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-343 | External Review · Recommend Accept (guard: stageId === WORKFLOW_STAGE_ID_EXTERNAL_REVIEW) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-344 | External Review · Recommend Decline (guard: stageId === WORKFLOW_STAGE_ID_EXTERNAL_REVIEW) | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-460 | Select-revision-type side modal · form from selectRevisionDecisionForm / selectRevisionRecommendationForm; success closes modal and opens decision page | different: left out, because nobody reviews on a server | `ServerDefinition` |
| AFFW-461 | Minimum-reviews warning dialog · t('dashboard.proceedWithoutMinimumReviews') / t('dashboard.minimumConfirmedReviewsNotMet'); t('common.yesContinue') (isWarnabl… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| MAIL-004 | Author notification for the Accept decision. Key: EDITOR_DECISION_ACCEPT | different: left out, because a server has no such decision. 3.6 lists the email and never sends it | opened on both sides as manager: `management/settings/manageEmails` |
| NOTIF-021 | Editor decision: accept; value 0x100000E; mgr refs: EditorDecisionNotificationManager, PKPNotificationManager (2 referencing files). | different: left out, because a server has no such decision | `ServerDefinition` |
| NOTIF-022 | Editor decision: send to external review; value 0x100000F; mgr refs: EditorDecisionNotificationManager, PKPNotificationManager (2 referencing files). | different: left out, because nobody reviews on a server | `ServerDefinition` |
| NOTIF-023 | Editor decision: pending revisions; value 0x1000010; mgr refs: EditorDecisionNotificationManager, PendingRevisionsNotificationManager, PKPNotificationManager (… | different: left out, because nobody reviews on a server | `ServerDefinition` |
| NOTIF-024 | Editor decision: resubmit for review; value 0x1000011; mgr refs: EditorDecisionNotificationManager, PKPNotificationManager (2 referencing files). | different: left out, because nobody reviews on a server | `ServerDefinition` |
| NOTIF-025 | Editor decision: new review round; value 0x1000030; mgr refs: EditorDecisionNotificationManager, PKPNotificationManager (2 referencing files). | different: left out, because nobody reviews on a server | `ServerDefinition` |
| NOTIF-026 | Editor decision: decline; value 0x1000012; mgr refs: EditorDecisionNotificationManager, PKPNotificationManager (2 referencing files). | different: only the email. 3.6 stores a notification as well and shows it nowhere | done on both sides as manager: decline and revert, with the email; `Tests\Feature\Workflow\DecisionApiTest` for the shared code, [ops 362](../decisions/ops.md) |
| NOTIF-027 | Editor decision: send to production; value 0x1000013; mgr refs: EditorDecisionNotificationManager, PKPNotificationManager (2 referencing files). | different: left out, because a server has no such decision | `ServerDefinition` |
| NOTIF-028 | Editor decision: revert decline; value 0x1000020; mgr refs: EditorDecisionNotificationManager, PKPNotificationManager (2 referencing files). | different: only the email. 3.6 stores a notification as well and shows it nowhere | done on both sides as manager: decline and revert, with the email; `Tests\Feature\Workflow\DecisionApiTest` for the shared code, [ops 362](../decisions/ops.md) |
| VUE-086 | Select revision target for decision side modal (useWorkflowDecisions) | different: left out, because nobody reviews on a server | `ServerDefinition` |

## U35 Stage participants (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-675 | Edit participant · empty-state text (guard: {if !$isChangePermitMetadataAllowed && !$isChangeRecommendOnlyAllowed}) | different: "Edit" is not offered where nothing can be changed | assigned, edited, notified and removed on both sides as manager: a moderator; `Tests\Feature\Workflow\ParticipantApiTest` for the shared code, [U35](../../refactor/parity/U35.md) |
| NOTIF-014 | Editor assignment (submission stage) type; value 0x1000004; mgr refs: EditorAssignmentNotificationManager, PKPNotificationManager (4 referencing files). | different: left out, because Production is the only stage of a server | `ServerDefinition` |
| NOTIF-016 | Editor assignment (external review stage) type; value 0x1000006; mgr refs: EditorAssignmentNotificationManager, PKPNotificationManager (4 referencing files). | different: left out, because Production is the only stage of a server | `ServerDefinition` |
| NOTIF-017 | Editor assignment (editing stage) type; value 0x1000007; mgr refs: EditorAssignmentNotificationManager, PKPNotificationManager (4 referencing files). | different: left out, because Production is the only stage of a server | `ServerDefinition` |

## U36 Submission files (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-133 | Files panel · header "Add file" button (addFileLabel) opening the browser dialog | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-134 | Files panel · empty-state upload link (emptyLabel + emptyAddLabel) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-135 | Files panel · Dropzone uploader bound to apiUrl with {fileStage} query and uploadProgressLabel | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-136 | Files panel · opens edit side modal (common.editItem) with form action <action>/<id>?stageId= | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-137 | Files panel · remove confirm (common.remove / removeConfirmLabel, common.yes/common.no, modalStyle: 'negative'), DELETEs <apiUrl>/<id>?stageId= | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-138 | Files panel · upload cancel + post-save item refresh and focus return | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-139 | Files item · Edit button (guard: v-if="item.fileId" branch) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-140 | Files item · Remove button, warnable | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-141 | Files item · genre badge (guard: v-if="item.genreId", :is-primary="isPrimaryGenre") | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-142 | Files item · quick genre-type buttons + otherLabel button opening edit (guard: v-if="!item.genreId"), PUTs genreId | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-143 | Files item · in-progress upload row with cancel (guard: v-else of item.fileId) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-144 | Files edit modal · emits setForm / formSuccess | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-145 | Selectable file row (decision promote-files, file attachers) · checkbox slot, genre badge, download link (guard: v-if="url") | different: only the library is chosen from | done on both sides as manager: decline and revert, with the email; `Tests\Feature\Workflow\DecisionApiTest` for the shared code, "Attach Files" |
| AFFW-474 | File list · "Upload" header button · opens legacy FileUploadWizard (guard: enabledActions.includes(Actions.FILE_UPLOAD) from managerConfig.permittedActions) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-475 | File list · "Upload/Select files" header button · opens grid selectFiles modal (guard: enabledActions.includes(Actions.FILE_SELECT_UPLOAD)) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-476 | File list · "Download all" bottom link · window.location.href to downloadAllFiles (guard: enabledActions.includes(Actions.FILE_DOWNLOAD_ALL) && filesCount) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-477 | File list · per-row select checkbox · fileManagerStore.toggleSelectedFile(file) for selection sets (guard: enabledActions.includes(Actions.FILE_SELECT) — *_SEL… | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-478 | File list · file-name link · opens/downloads the file in new tab (guard: v-if="file.url") | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-480 | File list · row action "Update file" · legacy ManageFileApiHandler::editMetadata modal (guard: enabledActions.includes(Actions.FILE_EDIT)) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-481 | File list · row action "More information" · opens FileInformationCenter modal (guard: enabledActions.includes(Actions.FILE_SEE_NOTES)) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-482 | File list · row action "Delete" (warnable) · confirm dialog → POST deleteFile (guard: enabledActions.includes(Actions.FILE_DELETE)) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-483 | Delete-file dialog · "OK" / "Cancel" buttons · confirm or dismiss deletion | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-484 | File metadata form modal · "Save" / "Cancel" buttons · submit or cancel submission-file metadata (guard: showButtons ? {label: t('common.save')} : null) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-485 | File metadata form modal · legacy wizard "Continue" bridge · triggers pkpFormRef.submit() (guard: if (!$container.length) return on [data-submission-file-metad… | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-586 | Upload file wizard · step-1 tab "Upload File" · jQuery-UI tab anchor to displayFileUploadForm | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-587 | Upload file wizard · step-2 tab "Review Details" · local tab anchor | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-588 | Upload file wizard · step-3 tab "Confirm" · local tab anchor | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-589 | Upload file wizard · Cancel / Continue / Complete wizard buttons · injected by FileUploadWizardHandler from these translate keys | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-590 | Upload file wizard step 1 · upload form (action #, posts via uploader) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-591 | Upload file wizard step 1 · "file to revise" selector (guard: {elseif $showFileSelector}, mandatory when $revisionOnly) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-592 | Upload file wizard step 1 · file-component/genre selector (guard: {if $showGenreSelector}) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-593 | Upload file wizard step 1 · "Ensuring a blind review" link action (guard: {if $ensuringLink}) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-594 | Upload file wizard step 1 · no-form fallback message (guard: {if $revisionOnlyWithoutFileOptions}) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-595 | Any legacy upload widget · Add/Change file browse button + drag-and-drop zone | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-596 | Upload file wizard step 2 · file metadata form (Save/Cancel emitted as formSubmitted/formCanceled) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-597 | Upload file wizard step 2 · dependent-files grid block (guard: {if $supportsDependentFiles}) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-598 | Upload file wizard step 3 · "Add Another File" button (guard: {if $fileStage != SUBMISSION_FILE_PROOF}) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-599 | Edit submission file modal · "Edit Metadata" tab anchor (editMetadataTab) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-609 | Review stage · "Select review files" modal · OK/Cancel posting updateReviewFiles | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-610 | Copyediting · "Select final draft files" modal · OK/Cancel posting updateFinalDraftFiles | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-611 | Copyediting · "Select copyedited files" modal · OK/Cancel posting updateCopyeditFiles | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-612 | Production · "Select proof files" modal · OK/Cancel posting updateProofFiles; hidden publicationId (guard: {if $publicationId}) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-613 | Any submission-files grid · search box + column select + Search button | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| AFFW-614 | Selectable file category grid · "Include files from all stages" toggle filter (auto-submits) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md); the window for a galley is in [U46](../../refactor/parity/U46.md), opened on both sides as manager, moderator and author: a preprint that is new, declined and posted |
| GRID-001 | Legacy AJAX file API — download/serve files. Ops: downloadFile, downloadLibraryFile, downloadAllFiles, recordDownload, enableLinkAction | different: addresses of the API, only for files that a server has | `PreprintFilesTest`; `Tests\Feature\Api\SubmissionFileApiTest` for the shared code |
| GRID-002 | Legacy AJAX file-manipulation API (base; each app subclasses it, GRID-067/088/100). Ops: deleteFile, cancelFileUpload, editMetadata, editMetadataTab, saveMetad… | different: addresses of the API, only for files that a server has | `PreprintFilesTest`; `Tests\Feature\Api\SubmissionFileApiTest` for the shared code |
| GRID-017 | Abstract base grid for simple file lists (shows file type). No own ops; subclasses supply role-assigned ops | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md) |
| GRID-018 | Abstract base grid for selectable file lists (SelectableItemFeature). No own ops | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md) |
| GRID-031 | Base grid for selectable submission-file category lists. No own ops; subclasses (GRID-015/020/023/027) supply them | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md) |
| GRID-035 | Abstract base for submission file grids (capabilities, stage authorization, filter, zip download). No own ops | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md) |
| GRID-066 | Legacy server-side file upload wizard. Ops: startWizard, displayFileUploadForm, uploadFile, editMetadata, finishFileSubmission | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md) |
| VUE-038 | Workflow-stage file manager (all WorkflowPage variants + FileAttacherWorkflowStage) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md) |
| VUE-053 | File metadata edit modal (registered as controller in all three app load.js; also opened from legacy file grids) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md) |
| VUE-100 | Edit submission file (wizard) side modal (SubmissionFilesListPanel) | different: left out, because a server has no files of the workflow, only galleys | [ops 350](../decisions/ops.md) |

## U37 Tasks & discussions (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-520 | Discussion display modal · "Attach files" button · opens FileAttacher (FileAttacherUpload, FileAttacherWorkflowStage) with "Add file"/"Attach selected" actions | different: from the computer and the library, because a server has no files of the workflow | done on both sides as manager, moderator and author: a task and its answers; `Tests\Feature\Workflow\TaskApiTest` for the shared code, [ops 350](../decisions/ops.md) |
| MAIL-077 | Orphan template (name mailable.editorAssignedManual.name); alternateTo="DISCUSSION_NOTIFICATION_PRODUCTION" | different: a template for tasks, as in new servers of 3.6, called "Assign Moderator" | `database/data/task_templates.php`, [ops 353](../decisions/ops.md) |
| VUE-037 | Reviewer-facing discussions surface (lib/pkp reviewer/review/step3.tpl, reviewCompleted.tpl) | different: left out, because nobody reviews on a server | `ServerDefinition` |

## U38 Submission activity log & notes (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-689 | Information Center notes · "Past Notes" expand/collapse (guard: {if $showEarlierEntries}) | different: notes of earlier versions are in a part of their own | `Tests\Feature\Api\NoteApiTest` for the shared code, [U36](../../refactor/parity/U36.md) |
| AFFW-697 | Submission history grid · "Show all events" filter toggle (ToggleFormHandler auto-submit) | different: all lines are always there | opened on both sides as manager: "Activity Log"; `Tests\Feature\Api\SubmissionActivityApiTest` for the shared code, [U38](../../refactor/parity/U38.md) |

## U39 Submission & Publisher Libraries (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFM-082 | Publisher library · Add File (upload + metadata modal, per file-type category). | different: one table with a column for the type | added and deleted as manager on the running server, added on both; `Tests\Feature\Api\LibraryFileApiTest` for the shared code, [U39](../../refactor/parity/U39.md) |
| AFFM-083 | Publisher library · row Edit file (metadata modal incl. public-access setting). | different: one table with a column for the type | added and deleted as manager on the running server, added on both; `Tests\Feature\Api\LibraryFileApiTest` for the shared code, [U39](../../refactor/parity/U39.md) |
| AFFM-084 | Publisher library · row Delete file (confirmation). | different: one table with a column for the type | added and deleted as manager on the running server, added on both; `Tests\Feature\Api\LibraryFileApiTest` for the shared code, [U39](../../refactor/parity/U39.md) |
| AFFW-615 | Submission Library modal · loads SubmissionDocumentsFilesGrid | different: one table with a column for the type | opened on both sides as manager and author: "Library" of a preprint, a file was added; `Tests\Feature\Api\LibraryFileApiTest` for the shared code, [U39](../../refactor/parity/U39.md) |
| AFFW-616 | Publisher Library modal · loads LibraryFileAdminGrid (canEdit=$canEdit passthrough) | different: one table with a column for the type | added and deleted as manager on the running server, added on both; `Tests\Feature\Api\LibraryFileApiTest` for the shared code, [U39](../../refactor/parity/U39.md), decision ui 507 |
| AFFW-619 | Publisher library (reachable from workflow) · Add file · OK/Cancel | different: one table with a column for the type | added and deleted as manager on the running server, added on both; `Tests\Feature\Api\LibraryFileApiTest` for the shared code, [U39](../../refactor/parity/U39.md) |
| AFFW-620 | Publisher library (reachable from workflow) · Edit file + replace-file uploader · OK/Cancel | different: one table with a column for the type | added and deleted as manager on the running server, added on both; `Tests\Feature\Api\LibraryFileApiTest` for the shared code, [U39](../../refactor/parity/U39.md) |
| GRID-021 | Base class for library file grids (category grid). Ops: fetchGrid, fetchRow, fetchCategory; op methods addFile, uploadFile, saveFile, editFile, updateFile, del… | different: one table with a column for the type | opened on both sides as manager and author: "Library" of a preprint, a file was added; `Tests\Feature\Api\LibraryFileApiTest` for the shared code, [U39](../../refactor/parity/U39.md) |
| GRID-030 | Base grid for selectable library file lists (category-selectable). No own ops | different: one table with a column for the type | opened on both sides as manager and author: "Library" of a preprint, a file was added; `Tests\Feature\Api\LibraryFileApiTest` for the shared code, [U39](../../refactor/parity/U39.md) |
| GRID-034 | Submission document library grid (library-file subclass). Ops: addFile, uploadFile, saveFile, editFile, updateFile, deleteFile, viewLibrary | different: one table with a column for the type | opened on both sides as manager and author: "Library" of a preprint, a file was added; `Tests\Feature\Api\LibraryFileApiTest` for the shared code, [U39](../../refactor/parity/U39.md) |
| GRID-045 | Publisher/context library files settings grid. Ops: fetchGrid, addFile, uploadFile, saveFile, editFile, updateFile, deleteFile | different: one table with a column for the type | added and deleted as manager on the running server, added on both; `Tests\Feature\Api\LibraryFileApiTest` for the shared code, [U39](../../refactor/parity/U39.md) |

## U40 Publication metadata (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-711 | View submission metadata modal · read-only; blocks guarded by {if $authors}, {if $additionalMetadata // $dataAvailability // $fundingStatement}, {if $dataAvail… | different: left out, because nobody reviews on a server, only reviewers have this window | `ServerDefinition` |

## U41 Contributors & affiliations (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-681 | Contributor add/edit form (deprecated 3.4) · Save/Cancel | different: the form and the table of the library, those of 3.4 are gone | opened on both sides as author and manager: added, changed, ordered, made primary contact; `Tests\Feature\Publications\PublicationPartsApiTest` for the shared code |
| AFFW-685 | Contributors grid cell · principal-contact checkmark (guard: {if $isPrincipalContact}) | different: the form and the table of the library, those of 3.4 are gone | opened on both sides as author and manager: added, changed, ordered, made primary contact; `Tests\Feature\Publications\PublicationPartsApiTest` for the shared code |
| AFFW-686 | Contributors grid cell · include-in-browse checkmark (guard: {if $includeInBrowse}) | different: the form and the table of the library, those of 3.4 are gone | opened on both sides as author and manager: added, changed, ordered, made primary contact; `Tests\Feature\Publications\PublicationPartsApiTest` for the shared code |

## U44 Identifiers (publisher IDs & URN) (P12, P19)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-402 | Identifiers · identifier form (editorial config only) | different: the publisher ID is a field of "Metadata", and no plugin gives a server other identifiers, ops 191 | `publicationForms.js` of the library |
| AFFW-600 | Edit submission file modal · "Identifiers" tab anchor (guard: {if $showIdentifierTab}) | different: a server has no setting for identifiers of files, so the tab was empty | `ServerDefinition::fields()` |
| AFFW-603 | Identifiers tab (preprint/galley/file) · Save; branch guard {if $pubObject instanceof Preprint / Galley / SubmissionFile} | different: the publisher ID is in the form of the galley, interop R88 | `galleyForms.js` of the library, `DoiTest` |
| AFFW-607 | Assign public identifiers confirm · OK (guard: {if $pubObject instanceof Preprint}; extra text under {if $approval}) | different: no plugin gives a server identifiers that are assigned, ops 191 | `IdentifiedKind` |
| GRID-100 | OPS subclass of GRID-002 adding galley pub-id ops. Own ops: identifiers, updateIdentifiers, clearPubId | different: the publisher ID is in the form of the galley, interop R88 | `galleyForms.js` of the library, `DoiTest` |

## U45 DOIs (P12, P19)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFM-155 | DOIs · status/object filters sidebar toggle. | different: the same filters, but one at a time, as in all applications | opened on both sides as manager: `dois`; `doiStatuses.test.js`, `DoiTest`, [ops 359](../decisions/ops.md) |

## U46 Galleys (P15, P20)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| NEW-022 | A galley says whether the text editor made it and how many versions its file has (generatedFrom, revisionCount) | different: `revision` says how many files a galley has had. A server has no text editor for the full text | `GalleyResource` |

## U47 Media files (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-558 | Media files table · "Batch link media" header button · opens MediaFileManagerBatchLinkImagesModal (guard: enabledActions.includes(Actions.MEDIA_FILE_BATCH_LINK… | different: "Batch Link Media" is offered only if there is a file for the web | two pictures were uploaded and one deleted on both sides as manager; `Tests\Feature\Files\FileActionsTest` for the shared code, [U47](../../refactor/parity/U47.md) |
| AFFW-569 | Batch link images modal · "Link media" / "Cancel" buttons · applies high-res selections per web-version row (guard: :disabled="!webVersionFiles?.length") | different: "Batch Link Media" is offered only if there is a file for the web | two pictures were uploaded and one deleted on both sides as manager; `Tests\Feature\Files\FileActionsTest` for the shared code, [U47](../../refactor/parity/U47.md) |
| VUE-063 | Batch link images to galley text side modal | different: "Batch Link Media" is offered only if there is a file for the web | two pictures were uploaded and one deleted on both sides as manager; `Tests\Feature\Files\FileActionsTest` for the shared code, [U47](../../refactor/parity/U47.md) |

## U48 JATS & Body Text (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-479 | File list · row action "Send to text editor" · opens WorkflowVersionDialogBody in sendToTextEditor mode (guard: enabledActions.includes(Actions.FILE_SEND_TO_ED… | different: left out, because a server has no files of the workflow, only galleys. It has no text editor for the full text either, as in 3.6 | [ops 350](../decisions/ops.md); `PreprintFilesTest` |

## U49 Publish, schedule & versions (P07, P08, P15)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-438 | Version dialog · Send-to-version select (guard: modeState.isTextEditorMode; includes t('publication.createVersion') option value create) | different: left out, because a server has no text editor for the full text, as in 3.6 | `definition.js` |
| AFFW-439 | Version modals · Version source select (guard: showWhen: ['sendToVersion','create'] unless isCreateMode) | different: left out, because a server has no text editor for the full text, as in 3.6 | `definition.js` |
| AFFW-442 | Schedule-for-publication modal · Update type select (guard: modeState.isPublishMode) | different: on the page "Preprint entry", the window for posting asks only whether it is meant | `preprintEntry/` |
| AFFW-443 | Schedule-for-publication modal · Summary of changes rich text (multilingual) (guard: modeState.isPublishMode) | different: on the page "Preprint entry", the window for posting asks only whether it is meant | `preprintEntry/` |
| AFFW-451 | Version dialog body · hosts useWorkflowVersionForm(mode); sendToTextEditor mode navigates to Body Text with import params | different: left out, because a server has no text editor for the full text, as in 3.6 | `definition.js` |
| API-065 | Extends API-042; adds PUT {submissionId}/publications/{publicationId}/relate and GET {submissionId}/publications/{publicationId}/_components/issue under submis… | different: the form of the preprint entry is made by the script, the API gives only its values | `PostingTest::test_s7_*` |
| MAIL-002 | Automatic email to authors when a publication is published. Key: AUTHOR_PUBLICATION_PUBLISHED (Sends on OPS too — the shared listener runs there; OPS only omit… | different: only on servers that do not send POSTED_ACK, so that nobody gets two | `MailTest::test_a_server_can_leave_it_out` |
| NOTIF-035 | Approve submission (catalog/publication approval) type; value 0x100001B; mgr refs: ApproveSubmissionNotificationManager, NotificationManager (app), PKPApproveS… | different: left out, because a server sends neither: they are about the catalog of a press | `PostingTest` |
| NOTIF-037 | Format needs approved submission type; value 0x100001D; mgr refs: ApproveSubmissionNotificationManager, NotificationManager (app), PKPApproveSubmissionNotifica… | different: left out, because a server sends neither: they are about the catalog of a press | `PostingTest` |

## U52 Payments & APCs (P18)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| NOTIF-036 | Configure payment method prompt type; value 0x100001C; mgr refs: NotificationManager (app), PKPNotificationManager (3 referencing files). | different: a server takes no payments | nothing in OPS 3.6 sends it either |
| NOTIF-047 | Payment required type; value 0x1000028; mgr refs: PKPNotificationManager (2 referencing files). | different: a server takes no payments | nothing in OPS 3.6 sends it either |

## U53 Users management (P06, P10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFM-107 | Users & roles · user row · Enable/Disable account (side modal with reason). | different: "Enable User" has no field for a reason, because the user read it when disabled again | with the scripts and tests of OJS, [U53](../../refactor/parity/U53.md) |
| AFFM-207 | Context wizard · Users grid · row Enable/Disable user (reason modal). | different: without a reason when a user is enabled again | [U53](../../refactor/parity/U53.md) |

## U54 Roles configuration (P06, P10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFM-111 | Users & roles · Roles grid · row Remove role (confirmation). | different: only for roles that nobody ever had and that did not come with the application | with the scripts and tests of OJS, [U54](../../refactor/parity/U54.md) |

## U56 Emails management (P06, P10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFM-085 | Workflow emails · Email setup form (signature, bounce address, options + Save). | different: "Preprint Posted" is on the tab "Posting" | [ops 45](../decisions/ops.md); the journey of [run.sh](../../../packages/core/tests/browser/run.sh) saves both |
| SET-053 | Email settings — keys: default, sendmail_path, smtp, smtp_server, smtp_port, smtp_auth, smtp_username, smtp_password, smtp_suppress_cert_check, allow_envelope_… | different: they are the settings for mail of Laravel in `.env` | `config/mail.php`, `config/pkp.php` |

## U57 Languages & locales (P06, P10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| API-003 | UI translation bundle (base _i18n): GET ui.js. | different: the texts are built with the scripts, one file for each language | `packages/core/resources/js/build/translations.test.js` |

## U59 Hosted journals (site admin) (P06, P10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| SET-006 | Context — journal/press/server settings entity (133 props). Overlaid by all three apps (SET-029, SET-035, SET-041). | different: without `numPageLinks`, `rateReviewerOnQuality`, `defaultMetricType` and the fields of LOCKSS and CLOCKSS, because nothing in the application reads them | `CommonSettings`, `ApplicationTest` of the application |

## U61 System administration & jobs (P06, P10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFM-187 | Site admin · Clear Data Caches button. | different: one button "Delete Caches" for both | [ui.md](../../refactor/decisions/ui.md) "Site administration" 8 |
| AFFM-188 | Site admin · Clear Template Cache button (confirm). | different: one button "Delete Caches" for both | [ui.md](../../refactor/decisions/ui.md) "Site administration" 8 |
| AFFM-189 | Site admin · Clear scheduled task execution logs button (confirm). | different: left out, because there are no such files; System Information has the last run of each task | [ui.md](../../refactor/decisions/ui.md) "Site administration" 9 |
| AFFM-236 | System info · Check for updates link (re-renders with latest-version info). | different: the newest version is asked for once a day in the background | [install.md](../../refactor/decisions/install.md) 45 |
| JOB-063 | Infra — abstract scheduler; registers core scheduled tasks + plugin schedules (CLI) + web-based runner entry. | different: it is the scheduler of Laravel | `packages/core/routes/console.php`, `routes/console.php` of the application |
| JOB-064 | Infra — per-app PKPScheduler subclass registering app-specific scheduled tasks (one class per app). | different: it is the scheduler of Laravel | `packages/core/routes/console.php`, `routes/console.php` of the application |
| JOB-065 | Infra — abstract base class for all scheduled tasks (execution + logging contract). | different: it is the scheduler of Laravel | `packages/core/routes/console.php`, `routes/console.php` of the application |
| JOB-066 | Infra — helper for scheduled-task execution logging and admin error notification emails. | different: nobody gets an email; System Information and the log have the error | [install.md](../../refactor/decisions/install.md) 42 |
| SET-062 | Job queue settings — keys: default_connection, default_queue, job_runner, job_runner_max_jobs, job_runner_max_execution_time, job_runner_max_memory, job_runner… | different: one switch `WEB_RUNNER` and the queues of Laravel | [install.md](../../refactor/decisions/install.md) 41 |
| SET-063 | Scheduled task settings — keys: task_runner, task_runner_interval, scheduled_tasks_report_error_only. Per-app: comment-only diff (OJS/OMP link deploy docs; OPS… | different: one switch `WEB_RUNNER` and the queues of Laravel | [install.md](../../refactor/decisions/install.md) 41 |

## U62 Plugins management (P06, P10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFM-046 | Website plugins · Installed grid · row Delete plugin (confirmation). | different: `php artisan plugin:remove` on the server, not in the browser | [U62](../../refactor/parity/U62.md) |
| AFFM-047 | Website plugins · Installed grid · row Upgrade (upload-tarball modal). | different: `php artisan plugin:install` with the newer archive on the server, not in the browser | [U62](../../refactor/parity/U62.md) |
| AFFM-048 | Website plugins · Installed grid · Upload A New Plugin (file-upload modal). | different: `php artisan plugin:install` on the server, not in the browser | [U62](../../refactor/parity/U62.md) |
| AFFM-049 | Website plugins · Plugin gallery grid · category/search filter. | different: left out, because `php artisan plugin:install` takes the address that the author of a plugin gives | [U62](../../refactor/parity/U62.md) |
| AFFM-050 | Website plugins · Plugin gallery grid · row View details modal. | different: left out, because `php artisan plugin:install` takes the address that the author of a plugin gives | [U62](../../refactor/parity/U62.md) |
| AFFM-228 | Site settings · Plugins · site-wide plugin grid (same row controls as AFFM-044..048, site scope). | different: only plugins that work for the whole site, and OPS brings none. The list says where the others are | opened on both sides as administrator: `admin/settings`; interop P7, [U62](../../refactor/parity/U62.md) |
| AFFM-229 | Site settings · Plugins · plugin gallery grid (same controls as AFFM-049..051). | different: left out, because `php artisan plugin:install` takes the address that the author of a plugin gives | [U62](../../refactor/parity/U62.md) |
| GRID-041 | Plugin gallery grid (browse/install from pkp plugin gallery). Ops: fetchGrid, fetchRow, viewPlugin, installPlugin, upgradePlugin | different: left out, because `php artisan plugin:install` takes the address that the author of a plugin gives | [U62](../../refactor/parity/U62.md) |
| NOTIF-009 | Plugin enabled type; value 0x5000001; mgr refs: PKPNotificationManager (2 referencing files). | different: a message on the screen, which is not stored | [U62](../../refactor/parity/U62.md) |
| NOTIF-010 | Plugin disabled type; value 0x5000002; mgr refs: PKPNotificationManager (2 referencing files). | different: a message on the screen, which is not stored | [U62](../../refactor/parity/U62.md) |

## U63 Import & export (P22, P24, P25, P29)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| GRID-052 | Selectable users grid for import/export plugins. Ops: fetchGrid, fetchRow | different: a server has no tool for users, in 3.6 neither | `ToolApiTest` |
| GRID-102 | Exportable galleys-with-pub-ids grid (pub-id export plugins). Ops: fetchGrid, fetchRow | different: 3.6 has no page that shows it | spec U63, "Unmounted DOI export grids"; DOIs are registered on their own page |
| GRID-103 | Exportable submissions-with-pub-ids grid; subclass of GRID-105 inheriting its ops (fetchGrid, fetchRow) | different: 3.6 has no page that shows it | spec U63, "Unmounted DOI export grids"; DOIs are registered on their own page |
| GRID-105 | Exportable published (posted) submissions grid (export plugins). Ops: fetchGrid, fetchRow | different: 3.6 has no page that shows it | spec U63, "Unmounted DOI export grids"; DOIs are registered on their own page |

## U64 Statistics — usage (P11, P19)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| JOB-026 | Queued — removes double-clicks from temp usage records per COUNTER rules. | different: two views of the same thing are one, whatever its address, business 120 | `compare/run.sh ops --usage`, `Tests\Feature\UsageTest`; the same log gives the same rows |

## U70 Catalog management (P14)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| NOTIF-038 | Visit catalog prompt type; value 0x100001E; mgr refs: ApproveSubmissionNotificationManager, NotificationManager (app), PKPApproveSubmissionNotificationManager,… | different: left out, because a server has no catalog | `ServerDefinition` |

## U71 Internal Review stage (P30)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| NOTIF-015 | Editor assignment (internal review stage) type; value 0x1000005; mgr refs: EditorAssignmentNotificationManager, NotificationManager (app) (3 referencing files). | different: left out, because nobody reviews on a server | `ServerDefinition` |
| NOTIF-020 | Editor decision: send to internal review; value 0x100000D; mgr refs: EditorDecisionNotificationManager, NotificationManager (app) (3 referencing files). | different: left out, because nobody reviews on a server | `ServerDefinition` |
| NOTIF-030 | Pending internal-review revisions type; value 0x1000015; mgr refs: NotificationManager (app), PendingRevisionsNotificationManager, PKPNotificationManager (7 re… | different: left out, because nobody reviews on a server | `ServerDefinition` |

## U75 Preprint relations (P15, P20)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-385 | Publication tab (OPS) · Relation dropdown, paired horizontally with version control (component registered only in WorkflowPageOPS.vue) | different: a page of the version instead of a panel behind a button | [ops 165](../decisions/ops.md) |

## Parked as probably dead in 3.6, see UNASSIGNED.md of the e2e project (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| API-066 | Legacy non-versioned entry point api/genres/ (outside v1/) mounting the shared GenreController (API-021) — recorded mechanically. | different: left out, because the components are at `genres` of the API | `Tests\Feature\Api\GenreApiTest` for the shared code |
| JOB-001 | Queued — abstract base class all PKP jobs extend (queue/connection defaults). | different: the jobs of Laravel need no class above them | `packages/core/src/Jobs` |
| JOB-028 | Queued — test fixture job that always fails (queue smoke-testing). | different: left out, because they were for trying out the queue | `Tests\Feature\Api\SystemApiTest` for the shared code has jobs that fail |
| JOB-029 | Queued — test fixture job that always succeeds (queue smoke-testing). | different: left out, because they were for trying out the queue | `Tests\Feature\Api\SystemApiTest` for the shared code has jobs that fail |
| JOB-047 | Scheduled — abstract base task for staged file processing (stage/processing/archive/reject dirs). | different: each task looks for its own files | `UsageFiles` |
| NOTIF-011 | Base value for plugin-defined types; value 0x6000001; no references found outside the defining file (0 referencing files). | different: a plugin sends notifications of Laravel, without numbers | `Pkp\Core\Notifications` |
| PLUG-024 | generic; relay a posted preprint into a journal submission (PreprintToJournalPlugin, no docblock brief); no settings form; lazy-load | different: left out, because OPS 3.6 does not bring it | `plugins/generic` of 3.6 |

## Untested by the e2e project: command line, installation, configuration, the frame of the grids (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-712 | Any grid · header actions region (guard: {if $grid->getActions(GRID_ACTION_POSITION_ABOVE)}) | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: every list of this file |
| AFFW-713 | Any grid · above-grid action buttons (e.g. Upload File, Add Reviewer) | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: every list of this file |
| AFFW-714 | Any grid · below-grid action buttons (guard in grid.tpl: {if $grid->getActions(GRID_ACTION_POSITION_BELOW) // $grid->getFootNote()}) | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: every list of this file |
| AFFW-715 | Any grid · last-column header actions (guard: {if $smarty.foreach.columns.last && $grid->getActions(GRID_ACTION_POSITION_LASTCOL)}) | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: every list of this file |
| AFFW-716 | Any grid row · expand row-actions toggle (guard: {if $row->hasActions() && $column->hasFlag('firstColumn')} + {if $row->getActions(GRID_ACTION_POSITION_DEFAULT… | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: every list of this file |
| AFFW-717 | Any grid row · inline left row actions (guard: {if $row->getActions(GRID_ACTION_POSITION_ROW_LEFT)}) | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: every list of this file |
| AFFW-718 | Any grid row · expanded control-row action buttons (guard: {if $row->getActions(GRID_ACTION_POSITION_DEFAULT)}) | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: every list of this file |
| AFFW-719 | Any grid cell · cell-level link actions (guard: {if count($actions) gt 0}) | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: every list of this file |
| AFFW-720 | Selectable grids (manage files, limit review files) · per-row select checkbox (checked via {if $selected}) | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: "Roles", "Languages", "Sections" |
| AFFW-721 | Grid cell · checkbox bound to a default cell action (guard: {if count($actions) gt 0}; {if $disabled}disabled{/if}) | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: "Roles", "Languages", "Sections" |
| AFFW-722 | Grid cell · radio bound to a default cell action (guard: {if count($actions) gt 0}) | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: "Roles", "Languages", "Sections" |
| AFFW-723 | Grid cell · status icon as action or static (guard: {if count($actions) gt 0}{elseif $status}) | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: "Roles", "Languages", "Sections" |
| AFFW-724 | Grid cell · boolean checkmark (guard: {if $isChecked}) | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: "Roles", "Languages", "Sections" |
| AFFW-725 | Any paged grid · items-per-page select + page links | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: "Preprints" of the dashboard |
| AFFW-726 | Orderable grid · Save Order / Cancel ordering | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: contributors were put in order |
| AFFW-727 | Collapsible grid · expand/collapse control | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: categories, the list of people to assign |
| AFFW-728 | Infinite-scroll grid · "load more" action (guards: {if $iterator->getCount()} + {if $moreItemsLinkAction}) | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: categories, the list of people to assign |
| AFFW-729 | All grid/link actions · the anchor renderer for every link action (tooltip guard: {if $action->getToolTip()}) | different: the buttons and questions of the library | opened on both sides: the questions before deleting, `lib/ui-library/src/components/Modal` |
| AFFW-730 | Any button · attaches confirmation dialog (default {if !$modalStyle}basic{/if}) | different: the buttons and questions of the library | opened on both sides: the questions before deleting, `lib/ui-library/src/components/Modal` |
| AFFW-731 | Any button · generic/redirect action binding for an existing button element | different: the buttons and questions of the library | opened on both sides: the questions before deleting, `lib/ui-library/src/components/Modal` |
| AFFW-732 | Workflow notification · embedded action button inside a notification | different: the buttons and questions of the library | opened on both sides: the questions before deleting, `lib/ui-library/src/components/Modal` |
| AFFW-733 | Listbuilder widget · add/delete/order controls region | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: "Navigation" |
| AFFW-734 | Listbuilder row · per-row delete/edit actions (guards: {if $row->getId()}, {if !$row->getId() // $row->getIsModified()}) | different: the grids of 3.6 are gone, all lists are the table of the library | `lib/ui-library/src/components/Table`; opened on both sides: "Navigation" |
| CLI-001 | Generate/validate the app key in config.inc.php. Verbs: generate, validate, configure, ciphers, usage | different: `php artisan key:generate` | `config:convert` keeps the key of 3.6, `ConfigConverterTest` |
| CLI-002 | Compile a complete swagger.json file for hosting API documentation | different: better, `php artisan ops:api:document openapi.json` writes it from the code, with the plugins of the installation | `ApiDocumentTest` of the core |
| CLI-003 | Get the value of application constants | different: left out, because constants are enums and an editor shows them | plan.md 9 |
| CLI-004 | Copy, prepare and convert an Apache access log file into the new format needed for stats reprocessing | different: left out, because every version since 3.4 writes the new format | plan.md 9 |
| CLI-005 | Convert an old usage stats log file (releases < 3.4) into the new format | different: left out. The upgrade from 3.3 converts the logs of today and yesterday and refuses while older ones wait, so none is left to convert | `packages/core/tests/upgrade/run.sh`; [operation.md](../../refactor/operation.md) |
| CLI-007 | Generate example Geo metric data | different: left out, because tests make such data with factories | the factories in `packages/core/database/factories` |
| CLI-008 | Generate example metric data | different: left out, because tests make such data with factories | the factories in `packages/core/database/factories` |
| CLI-009 | Compile documentation on hooks | different: left out, because plugins listen to classes of events | [plugins.md](../../refactor/plugins.md) lists them |
| CLI-013 | Mark a locale key as fuzzy across all locales except en | different: left out, because Weblate does it | `docs/shared-core/working.md` |
| CLI-015 | Move a locale key from an application's locale files to the pkp-lib locale files | different: left out, because it was for work on 3.x | `packages/core/lang`, `apps/ops/lang` |
| CLI-016 | Parse existing citations. Verbs: all, context, submission | different: left out, because references are read when they are saved | plan.md 9 |
| CLI-017 | Get information about installed/available plugins. Verbs: list, info | different: the administration lists them | `Pkp\Core\Tests\PluginManagerTest` |
| CLI-018 | Remove a locale key from all locale files | different: left out, because it was for work on 3.x | `packages/core/lang`, `apps/ops/lang` |
| CLI-019 | Replace a {$variable} in a specific locale key across all locales | different: left out, because it was for work on 3.x | `packages/core/lang`, `apps/ops/lang` |
| CLI-022 | Set a version number for each publication | different: left out, because the upgrade to 3.6 gives every version its number | plan.md 9 |
| CLI-025 | Delete submissions (usage: submission_id [...]) | different: left out, because managers delete submissions in the browser | plan.md 9 |
| CLI-028 | Merge two user accounts (extends PKP\cliTool\MergeUsersTool) | different: left out, because managers merge accounts in the browser | plan.md 9 |
| SET-046 | General settings — keys: app_key, installed, base_url, strict, sentry_dsn, session_cookie_name, session_cookie_path, session_lifetime, session_samesite, time_z… | different: errors go to the log and not to Sentry, all others are there | `.env`, `ConfigConverterTest`, which also names what has no effect any more |
| SET-048 | Cache settings — keys: default, path, web_cache, web_cache_hours. | different: pages are not kept, they are fast enough without | `CACHE_STORE`, `ConfigConverterTest` |
| SET-050 | File settings — keys: files_dir, public_files_dir, public_user_dir_size, umask. | different: files get the umask of the server | `FILES_DIR`, `PUBLIC_FILES_DIR`, `PUBLIC_IMAGE_QUOTA`, `ConfigConverterTest` |
| SET-051 | Fileinfo/MIME settings — keys: mime_database_path. | different: PHP brings its own database | `ConfigConverterTest` |
| SET-056 | UI settings — keys: items_per_page, page_links, navigation_menu_max_depth. | different: they are settings of the website, and menus have two levels | `ConfigConverterTest` |
| SET-058 | External command-line tools — keys: tar, xslt_command; OMP only adds xslt_parameter_option (XSL parameter snippet for xslt_command) — the one real key divergen… | different: PHP does this itself | `ConfigConverterTest` |
| SET-060 | Debug settings — keys: show_stacktrace, display_errors, deprecation_warnings, log_web_service_info. | different: errors go to the log, `APP_DEBUG` shows them to a developer | `ConfigConverterTest` |
| SET-061 | Logging settings — keys: log_channel, log_level, log_stacks, log_daily_days, log_formatter. | different: no `log_formatter`, all others are there | `LOG_…`, `ConfigConverterTest` |
