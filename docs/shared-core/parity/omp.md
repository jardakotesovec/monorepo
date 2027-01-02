# What OMP does differently from 3.6

Taken from the complete list, where every thing that 3.6 does has an answer. What is equal or only better is not in this copy.

## U03 User profile (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| ROUTE-028 | User page base. Ops: index, authorizationDenied. Subclassed by app UserHandler in all three (ROUTE-052/071/087). | different: a refusal is said on the page that was asked for, `user/authorizationDenied` is gone; `user` leads to the profile as before | the addresses asked for as `rvaca`, beside 3.6 |
| ROUTE-071 | Extends PKPUserHandler (ROUTE-028); no new ops. | different: a refusal is said on the page that was asked for, `user/authorizationDenied` is gone; `user` leads to the profile as before | the addresses asked for as `rvaca`, beside 3.6 |

## U04 ORCID integration (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFU-108 | FieldOrcid · button "Request verification" · confirm dialog sendAuthorEmail, on Yes POSTs orcid/requestAuthorVerification/{authorId} (defers via currentValue='… | different: asked for in the menu of the contributor and not in the form, which is saved for itself | "Contributors" in the workflow, beside 3.6, [U41](../../refactor/parity/U41.md) |
| AFFU-109 | FieldOrcid · link-style "Resend" button · reopens send-email dialog · v-if="!hasOrcid && verificationRequested" | different: asked for in the menu of the contributor and not in the form, which is saved for itself | "Contributors" in the workflow, beside 3.6, [U41](../../refactor/parity/U41.md) |

## U05 Notifications center & email preferences (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFU-093 | Notifications · "Enable these types of notifications" checkbox (notification.allow), one per notification type · unchecking blocks the type | different: one choice for each kind in place of two boxes that could contradict each other, log 22 | `user/profile`, tab "Notifications", saved beside 3.6; `Tests\Feature\Notifications\NotifierTest` for the shared code |
| AFFU-094 | Notifications · "Send me an email" checkbox (notification.email), one per type · JS-disabled when its allow-pair is unchecked | different: one choice for each kind in place of two boxes that could contradict each other, log 22 | `user/profile`, tab "Notifications", saved beside 3.6; `Tests\Feature\Notifications\NotifierTest` for the shared code |
| AFFU-117 | Notification options · JS config fragment only (fetchNotificationUrl, requestOptions JSON) — zero visible controls | different: notices come with the answer to what was done, there is nothing to configure | the notice after saving, on every form |
| NOTIF-004 | Forbidden-action type; value 0x0000004; mgr refs: PKPNotificationManager (1 referencing file). | different: nothing in 3.6 sends them, a refusal is said on the page | the page of a submission without access, beside 3.6 |
| NOTIF-005 | Information type; value 0x0000005; mgr refs: PKPNotificationManager (1 referencing file). | different: nothing in 3.6 sends them, a refusal is said on the page | the page of a submission without access, beside 3.6 |
| NOTIF-006 | Help type; value 0x0000006; mgr refs: PKPNotificationManager (1 referencing file). | different: nothing in 3.6 sends them, a refusal is said on the page | the page of a submission without access, beside 3.6 |

## U06 User invitations (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFU-122 | Accept invitation · mounts Vue AcceptInvitationPage with steps/invitationId/invitationKey props (backend layout) · | different: one page asks for everything in place of three steps | the link of an invitation, accepted beside 3.6; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-126 | Accept-invitation wizard · step tabs · clicking a started step opens it via store.openStep · | different: one page asks for everything in place of three steps | the link of an invitation, accepted beside 3.6; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-127 | Accept-invitation wizard · Cancel button · confirm dialog with acceptInvitation.cancelInvite.button (redirect away) / userInvitation.cancel.goBack (close) · | different: the page can be left without a question, as nothing was saved | the link of an invitation, beside 3.6 |
| AFFU-128 | Accept-invitation wizard · Back button · v-if="!store.isOnFirstStep" · | different: one page asks for everything in place of three steps | the link of an invitation, accepted beside 3.6; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-129 | Accept-invitation wizard · Continue/Accept primary button · label is server-provided currentStep.nextButtonLabel · v-if="store.currentStep.id !== 'verifyOrcid'… | different: one page asks for everything in place of three steps | the link of an invitation, accepted beside 3.6; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-132 | Accept invitation · username field · required, prefilled from payload · | different: one page asks for everything in place of three steps | the link of an invitation, accepted beside 3.6; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-133 | Accept invitation · password field · required, description shows MIN_PASSWORD_LENGTH · | different: one page asks for everything in place of three steps | the link of an invitation, accepted beside 3.6; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-135 | Accept invitation · user-details form fields group · fields come from the server form object (props.form); payload synced via updateUserDetailsForm · | different: one page asks for everything in place of three steps | the link of an invitation, accepted beside 3.6; `Tests\Feature\Accounts\InvitationTest` for the shared code, [U06](../../refactor/parity/U06.md) |
| AFFU-136 | Accept-invitation review · Edit user-details button · shown in v-else branch of v-if="store.userId != null" (new users only) · | different: what was typed is still on the page, so nothing has to be shown again | the link of an invitation, beside 3.6 |
| AFFU-137 | Accept-invitation review · read-only summaries (username, ORCID, user-details display, roles table) · display-only · | different: what was typed is still on the page, so nothing has to be shown again | the link of an invitation, beside 3.6 |
| VUE-001 | Accept-invitation flow (roles, account details, ORCID verify) mounted from lib/pkp invitation/acceptInvitation.tpl · | different: a page for readers with one form, without the steps | the link of an invitation, beside 3.6 |

## U07 Journal identity & about pages (P06, P10, P43)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| ROUTE-061 | Information pages. Ops: index, readers, authors, librarians, competingInterestPolicy, sampleCopyrightWording. | different: `information/competingInterestPolicy` is not found, as 3.6 shows an empty page there: the setting is gone | `Tests\Feature\Site\AboutPagesTest`; the pages were opened in the application, [U07](../../refactor/parity/U07.md) |

## U08 Navigation menus & site chrome (P43)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFR-005 | Header · OMP fallback primary menu: Announcements link ({if $enableAnnouncements}); Catalog link; About submenu → about, editorialMasthead, submissions, contac… | different: left out, because nothing in 3.6 uses this template | `primaryNavMenu.tpl`; a menu without entries is empty there too |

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

## U26 Review stage & rounds (P30)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| NOTIF-031 | Pending external-review revisions type; value 0x1000016; mgr refs: PendingRevisionsNotificationManager, PKPNotificationManager (6 referencing files). | different: the words of a journal, "Revision required.", [omp 537](../decisions/omp.md) | `DecisionApiTest`, `ReviewRoundApiTest` for the shared code; the journey of [run.sh](../../../packages/core/tests/browser/run.sh) takes a book through both reviews, [U26](../../refactor/parity/U26.md) |

## U27 Reviewer assignment & management (P30)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-630 | Create new reviewer · "show on masthead" indicator checkbox | different: a line to read instead of a box that nobody can change | `ReviewAssignmentApiTest`, `ReviewerCandidateApiTest` for the shared code; the journey of [run.sh](../../../packages/core/tests/browser/run.sh) asks reviewers and reads what they wrote, [U27](../../refactor/parity/U27.md) |
| AFFW-665 | Read review modal (OMP) · no recommendation control; handler flagged by {if $reviewAssignment->getDateCompleted()} | different: with the recommendation of the reviewer, which a press has now | [omp 48](../decisions/omp.md); the journey of [run.sh](../../../packages/core/tests/browser/run.sh) chooses one |

## U28 Reviewer's review (P30)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFU-166 | Step 3 · app-injected extra fields slot (OJS fills it with AFFU-169; OMP renders it empty) | different: with the recommendation of the reviewer, as in a journal | [omp 48](../decisions/omp.md); the journey of [run.sh](../../../packages/core/tests/browser/run.sh) chooses one |

## U30 Author response to reviews (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| VUE-008 | Author-facing review-round response request page (lib/pkp reviewResponse/requestAuthorResponse.tpl, ReviewResponseHandler) | different: the author answers in the window of the submission, where the reviews are | the link in the email to the author, [U30](../../refactor/parity/U30.md) |

## U32 Copyediting stage (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-356 | Copyediting (editorial) · notification panel (NOTIFICATION_TYPE_ASSIGN_COPYEDITOR, NOTIFICATION_TYPE_AWAITING_COPYEDITS) | different: the status above the page says what is missing, in place of a notice | "Copyediting" in the workflow, beside 3.6 |
| NOTIF-042 | Assign copyeditor prompt type; value 0x1000023; mgr refs: PKPEditingProductionStatusNotificationManager, PKPNotificationManager (9 referencing files). | different: worked out from the submission in place of a stored notice, which could be out of date, log 29 | "Copyediting" in the workflow and `dashboard/editorial`, beside 3.6 |
| NOTIF-043 | Awaiting copyedits status type; value 0x1000024; mgr refs: PKPEditingProductionStatusNotificationManager, PKPNotificationManager (9 referencing files). | different: worked out from the submission in place of a stored notice, which could be out of date, log 29 | "Copyediting" in the workflow and `dashboard/editorial`, beside 3.6 |

## U33 Production stage (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-364 | Production (editorial) · notification panel (OJS: ASSIGN_PRODUCTIONUSER/AWAITING_REPRESENTATIONS; OMP: VISIT_CATALOG/FORMAT_NEEDS_APPROVED_SUBMISSION per Workf… | different: the editors who are assigned to the book are told to add somebody for the formats, or that the formats are awaited. What is missing for the catalog is in the window for publishing, [omp 9](../decisions/omp.md) | "Production" in the workflow as editor and author, beside 3.6 |
| AFFW-376 | Production (author, OMP) · notification + discussions panels | different: the status above the page says what is missing, in place of a notice | "Production" in the workflow as editor and author, beside 3.6 |
| GRID-023 | Editor's proof file selection modal grid. Ops: fetchGrid, fetchRow, fetchCategory, addFile, downloadFile, deleteFile, updateProofFiles | different: files are taken over with "Select Files", and removed in the list | `Tests\Feature\BookFilesTest`; `PublicationFormatApiTest::test_a_format_takes_files_that_the_book_has_already`, [steps.mjs](../../../apps/omp/tests/browser/steps.mjs) |
| NOTIF-044 | Awaiting representations (galleys/formats) status type; value 0x1000025; mgr refs: PKPEditingProductionStatusNotificationManager, PKPNotificationManager (9 ref… | different: worked out from the submission in place of a stored notice, log 29 | "Production" in the workflow and `dashboard/editorial`, beside 3.6 |
| NOTIF-045 | Assign production user prompt type; value 0x1000026; mgr refs: PKPEditingProductionStatusNotificationManager, PKPNotificationManager (8 referencing files). | different: worked out from the submission in place of a stored notice, log 29 | "Production" in the workflow and `dashboard/editorial`, beside 3.6 |

## U34 Editorial decision recording (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-200 | Attach from file stage · stage switcher dropdown (guard: v-if="fileStages.length > 1") | different: all files of the workflow stand in one table under the names of their lists, so there is no stage to choose | "Attach Files", "Workflow Files", beside 3.6, [U37](../../refactor/parity/U37.md) |
| AFFW-201 | Attach from file stage · per-file checkbox list | different: all files of the workflow stand in one table under the names of their lists, so there is no stage to choose | "Attach Files", "Workflow Files", beside 3.6, [U37](../../refactor/parity/U37.md) |
| AFFW-202 | Attach from file stage · Back link + Attach selected (guard: :is-disabled="!selected.length") | different: all files of the workflow stand in one table under the names of their lists, so there is no stage to choose | "Attach Files", "Workflow Files", beside 3.6, [U37](../../refactor/parity/U37.md) |
| AFFW-208 | Attach from workflow stage · stage select | different: all files of the workflow stand in one table under the names of their lists, so there is no stage to choose | "Attach Files", "Workflow Files", beside 3.6, [U37](../../refactor/parity/U37.md) |
| AFFW-209 | Attach from workflow stage · per-namespace file managers (guard: v-if="selectedStage && fileManagerUploadNamespaces[selectedStage]") | different: all files of the workflow stand in one table under the names of their lists, so there is no stage to choose | "Attach Files", "Workflow Files", beside 3.6, [U37](../../refactor/parity/U37.md) |
| AFFW-210 | Attach from workflow stage · Back / Attach selected (guard: :is-disabled="!selectedFiles?.length") | different: all files of the workflow stand in one table under the names of their lists, so there is no stage to choose | "Attach Files", "Workflow Files", beside 3.6, [U37](../../refactor/parity/U37.md) |
| AFFW-211 | Attach from workflow stage · stage options and namespace resolution | different: all files of the workflow stand in one table under the names of their lists, so there is no stage to choose | "Attach Files", "Workflow Files", beside 3.6, [U37](../../refactor/parity/U37.md) |

## U35 Stage participants (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| NOTIF-039 | Editor assignment required type; value 0x100001F; mgr refs: PKPNotificationManager, SubmissionNotificationManager (5 referencing files). | different: worked out from the submission in place of a stored notice, log 29 | "Submission" in the workflow and "Needs editor" in `dashboard/editorial`, beside 3.6 |

## U36 Submission files (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-485 | File metadata form modal · legacy wizard "Continue" bridge · triggers pkpFormRef.submit() (guard: if (!$container.length) return on [data-submission-file-metad… | different: the window is made in one piece, there is nothing to connect | "Upload" in the workflow, beside 3.6 |
| AFFW-594 | Upload file wizard step 1 · no-form fallback message (guard: {if $revisionOnlyWithoutFileOptions}) | different: the button is not there when an author cannot send anything, files 2 | "Review" in the workflow as an author without a round for revisions, beside 3.6 |
| AFFW-612 | Production · "Select proof files" modal · OK/Cancel posting updateProofFiles; hidden publicationId (guard: {if $publicationId}) | different: files are taken over with "Select Files", and removed in the list | `PublicationFormatApiTest::test_a_format_takes_files_that_the_book_has_already`, [steps.mjs](../../../apps/omp/tests/browser/steps.mjs); `Tests\Feature\BookFilesTest` |
| AFFW-613 | Any submission-files grid · search box + column select + Search button | different: a list of files is short enough to be read, so it has no search | "Upload/Select Files", beside 3.6 |

## U40 Publication metadata (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFM-163 | Tools · Permissions · Reset article/monograph permissions submit (confirm). | different: published versions get the settings of the press again and the others are emptied, in the background | `management/tools#permissions`, beside 3.6, [U40](../../refactor/parity/U40.md) |

## U42 Citations & references (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-537 | Citations table · "Expand all"/"Collapse all" header button · toggles all structured-citation detail rows (guard: v-if="citationStore.citationsMetadataLookup") | different: above the table, beside "Reprocess all references" | `CitationManager` of the interface with its stories; "Expand All" is there where there is something to expand, [U42](../../refactor/parity/U42.md) |

## U44 Identifiers (publisher IDs & URN) (P12, P19)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-402 | Identifiers · identifier form (editorial config only) | different: the publisher ID is a field of "Metadata", and "Identifiers" is for those of plugins, interop R88 | `BookIdentifiers`, `IdentifierApiTest` |
| AFFW-600 | Edit submission file modal · "Identifiers" tab anchor (guard: {if $showIdentifierTab}) | different: identifiers of files are on the page "Identifiers", and the publisher ID of a file cannot be typed in, omp 191 | `BookIdentifiers` |
| AFFW-604 | Identifiers tab (submission/chapter/format/file) · Save; branch guard {if $pubObject instanceof Submission / Chapter / Representation / SubmissionFile} | different: the publisher ID is in the form of the chapter or the format, the others are together on the page "Identifiers", interop R88 | `publicationFormatForms.test.js`, `listItems.test.js`, `IdentifierApiTest` |
| GRID-088 | OMP subclass of GRID-002 adding pub-id ops and overriding editMetadata. Own ops: identifiers, updateIdentifiers, clearPubId | different: the publisher ID is in the form of the chapter or the format, the others are together on the page "Identifiers", interop R88 | `publicationFormatForms.test.js`, `listItems.test.js`, `IdentifierApiTest` |

## U45 DOIs (P12, P19)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFM-155 | DOIs · status/object filters sidebar toggle. | different: the same filters, but one at a time, as in all applications | `lib/ui-library/src/managers/DoiManager`, the component of OJS; `packages/core/tests/browser`, `doiStatuses.test.js` |

## U46 Galleys (P15, P20)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| VUE-040 | Publication galleys management (imported by all three WorkflowPage variants) | different: left out, because a press has publication formats, whose files are on the page of the formats | `PublicationFormatManager` |

## U49 Publish, schedule & versions (P07, P08, P15)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| NOTIF-035 | Approve submission (catalog/publication approval) type; value 0x100001B; mgr refs: ApproveSubmissionNotificationManager, NotificationManager (app), PKPApproveS… | different: the window for publishing and the status of the version say it, nobody has to be told on every page | [omp 9](../decisions/omp.md) |
| NOTIF-037 | Format needs approved submission type; value 0x100001D; mgr refs: ApproveSubmissionNotificationManager, NotificationManager (app), PKPApproveSubmissionNotifica… | different: the window for publishing names a format that readers do not see | [omp 9](../decisions/omp.md) |

## U52 Payments & APCs (P18)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| NOTIF-047 | Payment required type; value 0x1000028; mgr refs: PKPNotificationManager (2 referencing files). | different: nothing in OMP sends it, only a journal asks authors for a payment | `PaymentType` of OMP |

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
| AFFM-229 | Site settings · Plugins · plugin gallery grid (same controls as AFFM-049..051). | different: left out, because `php artisan plugin:install` takes the address that the author of a plugin gives | [U62](../../refactor/parity/U62.md) |
| GRID-041 | Plugin gallery grid (browse/install from pkp plugin gallery). Ops: fetchGrid, fetchRow, viewPlugin, installPlugin, upgradePlugin | different: left out, because `php artisan plugin:install` takes the address that the author of a plugin gives | [U62](../../refactor/parity/U62.md) |
| NOTIF-009 | Plugin enabled type; value 0x5000001; mgr refs: PKPNotificationManager (2 referencing files). | different: a message on the screen, which is not stored | [U62](../../refactor/parity/U62.md) |
| NOTIF-010 | Plugin disabled type; value 0x5000002; mgr refs: PKPNotificationManager (2 referencing files). | different: a message on the screen, which is not stored | [U62](../../refactor/parity/U62.md) |

## U64 Statistics — usage (P11, P19)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| JOB-026 | Queued — removes double-clicks from temp usage records per COUNTER rules. | different: two views of the same thing are one, whatever its address, business 120 | `compare/run.sh omp --usage`, `Tests\Feature\UsageTest`; the same log gives the same rows |

## U69 Monograph landing page (P18, P21)

| ROUTE-055 | Monograph (book) landing page + publication format access. Ops: book, view, download. | different: the number leads to the path of a book, [omp 517](../decisions/omp.md) | `BookController`, `BookFileController`, `BookFilesTest`, `SalesTest` |

## U70 Catalog management (P14)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFM-263 | Catalog management · single "All monographs" tab hosting catalog-list-panel (category/series views reached via its filters). | different: a list without the tab around it, [omp 514](../decisions/omp.md) | `CatalogManager.vue`, [steps.mjs](../../../apps/omp/tests/browser/steps.mjs) |
| AFFM-265 | Catalog management · filters sidebar (category / series scoping; switching filter changes featured/new-release context). | different: two selects above the list, [omp 514](../decisions/omp.md) | `CatalogApiTest::test_every_page_has_its_own_choice` |
| NOTIF-038 | Visit catalog prompt type; value 0x100001E; mgr refs: ApproveSubmissionNotificationManager, NotificationManager (app), PKPApproveSubmissionNotificationManager,… | different: a warning in the window for publishing | [omp 9](../decisions/omp.md) |

## U71 Internal Review stage (P30)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-301 | Submission stage (editorial, OMP) · Send to Internal Review (guard: isDecisionAvailable(submission, DECISION_INTERNAL_REVIEW)) | different: it is the first of the buttons, [omp 536](../decisions/omp.md) | `InternalReviewTest`; the journey of [run.sh](../../../packages/core/tests/browser/run.sh). Whoever only recommends has it alone, [omp 301](../decisions/omp.md) |

## U72 Chapters & work type (P07, P14)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-123 | Wizard (OMP) · chapters step · legacy ChapterGridHandler grid | different: in the step of the contributors, [omp 532](../decisions/omp.md) | `ChapterManager.vue` in the step of the contributors, `ChapterApiTest` |
| AFFW-237 | Workflow header · Work type dropdown (app-specific: declared only in OMP editorial header config; component registered only in WorkflowPageOMP.vue) | different: a window, which also has the dates of chapters | the kind of book in the header of the workflow, beside 3.6, [omp 150](../decisions/omp.md) |
| AFFW-425 | Chapters · chapter manager (OMP config files only) | different: one row for each chapter, [omp 525](../decisions/omp.md) | `ChapterManager.vue`, `ChapterApiTest` |
| AFFW-433 | Marketing → Publication Dates · publication dates form | different: the dates of chapters are chosen with the kind of the book, as both hold for all versions | the window behind the kind of book in the header, beside 3.6, [omp 150](../decisions/omp.md) |

## U73 Publication formats & proof terms (P07, P17, P24)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-608 | Approve format / proof-file completion confirm · OK; action setApproved vs setProofFileCompletion (guard: {if $pubObject instanceof Representation}{elseif inst… | different: one switch for a format in place of "approved" and "available" | [omp 8](../decisions/omp.md), `PublicationFormatApiTest::test_the_history_says_what_happened_to_formats` |
| AFFW-756 | Edit publication format modal · Identifiers tab (guards: {if !$remoteRepresentation && $representationId} + {if $showIdentifierTab}) | different: on the page "Identifiers" of the version, interop R88 | [omp 192](../decisions/omp.md), `listItems.test.js` |

## U74 ONIX metadata & export (P17, P24)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-258 | Workflow side menu · Marketing sub-items: Audience, Representatives, Publication Dates | different: the dates of chapters are in the window behind the kind of book | [omp 150](../decisions/omp.md), `marketing.test.js` |

## Parked as probably dead in 3.6, see UNASSIGNED.md of the e2e project (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFM-170 | Tools (OMP) · statistics settings form template with Save — no PHP op found by grep (dead-code candidate for Phase 1). | different: left out, because nothing in 3.6 leads to it | `management/tools`, beside 3.6 |
| JOB-001 | Queued — abstract base class all PKP jobs extend (queue/connection defaults). | different: jobs are those of Laravel | `packages/core/src/Jobs`, `Tests\Feature\Background` for the shared code |
| JOB-028 | Queued — test fixture job that always fails (queue smoke-testing). | different: left out, because they were only for tests of the queue | `admin/jobs`, beside 3.6 |
| JOB-029 | Queued — test fixture job that always succeeds (queue smoke-testing). | different: left out, because they were only for tests of the queue | `admin/jobs`, beside 3.6 |
| JOB-047 | Scheduled — abstract base task for staged file processing (stage/processing/archive/reject dirs). | different: each task looks for its own files | `UsageFiles` |

## Untested by the e2e project: command line, installation, configuration, the frame of the grids (wave 10)

| | What 3.6 does | What we do | Shown by |
|---|---|---|---|
| AFFW-712 | Any grid · header actions region (guard: {if $grid->getActions(GRID_ACTION_POSITION_ABOVE)}) | different: every table is one of the interface, with its buttons above, a menu in each row and texts for what was an icon | all tables of the workflow and the settings, beside 3.6 |
| AFFW-713 | Any grid · above-grid action buttons (e.g. Upload File, Add Reviewer) | different: every table is one of the interface, with its buttons above, a menu in each row and texts for what was an icon | all tables of the workflow and the settings, beside 3.6 |
| AFFW-714 | Any grid · below-grid action buttons (guard in grid.tpl: {if $grid->getActions(GRID_ACTION_POSITION_BELOW) // $grid->getFootNote()}) | different: every table is one of the interface, with its buttons above, a menu in each row and texts for what was an icon | all tables of the workflow and the settings, beside 3.6 |
| AFFW-715 | Any grid · last-column header actions (guard: {if $smarty.foreach.columns.last && $grid->getActions(GRID_ACTION_POSITION_LASTCOL)}) | different: every table is one of the interface, with its buttons above, a menu in each row and texts for what was an icon | all tables of the workflow and the settings, beside 3.6 |
| AFFW-716 | Any grid row · expand row-actions toggle (guard: {if $row->hasActions() && $column->hasFlag('firstColumn')} + {if $row->getActions(GRID_ACTION_POSITION_DEFAULT… | different: every table is one of the interface, with its buttons above, a menu in each row and texts for what was an icon | all tables of the workflow and the settings, beside 3.6 |
| AFFW-717 | Any grid row · inline left row actions (guard: {if $row->getActions(GRID_ACTION_POSITION_ROW_LEFT)}) | different: every table is one of the interface, with its buttons above, a menu in each row and texts for what was an icon | all tables of the workflow and the settings, beside 3.6 |
| AFFW-718 | Any grid row · expanded control-row action buttons (guard: {if $row->getActions(GRID_ACTION_POSITION_DEFAULT)}) | different: every table is one of the interface, with its buttons above, a menu in each row and texts for what was an icon | all tables of the workflow and the settings, beside 3.6 |
| AFFW-719 | Any grid cell · cell-level link actions (guard: {if count($actions) gt 0}) | different: every table is one of the interface, with its buttons above, a menu in each row and texts for what was an icon | all tables of the workflow and the settings, beside 3.6 |
| AFFW-721 | Grid cell · checkbox bound to a default cell action (guard: {if count($actions) gt 0}; {if $disabled}disabled{/if}) | different: what a click changed at once is an entry of the menu of the row | "Publication Formats" and the settings, beside 3.6 |
| AFFW-722 | Grid cell · radio bound to a default cell action (guard: {if count($actions) gt 0}) | different: what a click changed at once is an entry of the menu of the row | "Publication Formats" and the settings, beside 3.6 |
| AFFW-723 | Grid cell · status icon as action or static (guard: {if count($actions) gt 0}{elseif $status}) | different: every table is one of the interface, with its buttons above, a menu in each row and texts for what was an icon | all tables of the workflow and the settings, beside 3.6 |
| AFFW-724 | Grid cell · boolean checkmark (guard: {if $isChecked}) | different: every table is one of the interface, with its buttons above, a menu in each row and texts for what was an icon | all tables of the workflow and the settings, beside 3.6 |
| AFFW-727 | Collapsible grid · expand/collapse control | different: groups of a table are open, as they are short | "Library" and "Participants", beside 3.6 |
| AFFW-729 | All grid/link actions · the anchor renderer for every link action (tooltip guard: {if $action->getToolTip()}) | different: every table is one of the interface, with its buttons above, a menu in each row and texts for what was an icon | all tables of the workflow and the settings, beside 3.6 |
| AFFW-732 | Workflow notification · embedded action button inside a notification | different: the page itself has the button that a notice had | the stages of the workflow, beside 3.6 |
| AFFW-733 | Listbuilder widget · add/delete/order controls region | different: lists in forms are fields or tables with windows of their own | "Metadata", "Roles" and "Navigation" in the settings, beside 3.6 |
| AFFW-734 | Listbuilder row · per-row delete/edit actions (guards: {if $row->getId()}, {if !$row->getId() // $row->getIsModified()}) | different: lists in forms are fields or tables with windows of their own | "Metadata", "Roles" and "Navigation" in the settings, beside 3.6 |
| CLI-001 | Generate/validate the app key in config.inc.php. Verbs: generate, validate, configure, ciphers, usage | different: `php artisan key:generate` | `config:convert` keeps the key of 3.6, `ConfigConverterTest` |
| CLI-002 | Compile a complete swagger.json file for hosting API documentation | different: better, `php artisan omp:api:document openapi.json` writes it from the code, with the plugins of the installation | `ApiDocumentTest` of the core |
| CLI-003 | Get the value of application constants | different: left out, because constants are enums and an editor shows them | plan.md 9 |
| CLI-004 | Copy, prepare and convert an Apache access log file into the new format needed for stats reprocessing | different: left out, because every version since 3.4 writes the new format | plan.md 9 |
| CLI-005 | Convert an old usage stats log file (releases < 3.4) into the new format | different: left out. The upgrade from 3.3 converts the logs of today and yesterday and refuses while older ones wait, so none is left to convert | `packages/core/tests/upgrade/run.sh`; [operation.md](../../refactor/operation.md) |
| CLI-007 | Generate example Geo metric data | different: left out, because tests make such data with factories | `php artisan list omp` |
| CLI-008 | Generate example metric data | different: left out, because tests make such data with factories | `php artisan list omp` |
| CLI-009 | Compile documentation on hooks | different: left out, because plugins listen to classes of events | [plugins.md](../../refactor/plugins.md) lists them |
| CLI-013 | Mark a locale key as fuzzy across all locales except en | different: left out, because Weblate does it | `php artisan list omp` |
| CLI-015 | Move a locale key from an application's locale files to the pkp-lib locale files | different: left out, because it was for work on 3.x | `php artisan list omp` |
| CLI-016 | Parse existing citations. Verbs: all, context, submission | different: left out, because references are read when they are saved | plan.md 9 |
| CLI-017 | Get information about installed/available plugins. Verbs: list, info | different: the administration lists them | `Pkp\Core\Tests\PluginManagerTest` |
| CLI-018 | Remove a locale key from all locale files | different: left out, because it was for work on 3.x | `php artisan list omp` |
| CLI-019 | Replace a {$variable} in a specific locale key across all locales | different: left out, because it was for work on 3.x | `php artisan list omp` |
| CLI-022 | Set a version number for each publication | different: left out, because the upgrade to 3.6 gives every version its number | plan.md 9 |
| CLI-024 | Remove user interests that are not referenced by any user accounts. Verbs: --show, --remove | different: left out, because nobody sees interests that no account has | plan.md 9 |
| CLI-028 | Merge two user accounts (extends PKP\cliTool\MergeUsersTool) | different: left out, because managers merge accounts in the browser | plan.md 9 |
| SET-046 | General settings — keys: app_key, installed, base_url, strict, sentry_dsn, session_cookie_name, session_cookie_path, session_lifetime, session_samesite, time_z… | different: errors go to the log and not to Sentry, all others are there | `.env`, `ConfigConverterTest`, which also names what has no effect any more |
| SET-048 | Cache settings — keys: default, path, web_cache, web_cache_hours. | different: pages are not kept, they are fast enough without | `CACHE_STORE`, `ConfigConverterTest` |
| SET-050 | File settings — keys: files_dir, public_files_dir, public_user_dir_size, umask. | different: files get the umask of the server | `FILES_DIR`, `PUBLIC_FILES_DIR`, `PUBLIC_IMAGE_QUOTA`, `ConfigConverterTest` |
| SET-051 | Fileinfo/MIME settings — keys: mime_database_path. | different: PHP brings its own database | `ConfigConverterTest` |
| SET-056 | UI settings — keys: items_per_page, page_links, navigation_menu_max_depth. | different: they are settings of the website, and menus have two levels | `ConfigConverterTest` |
| SET-058 | External command-line tools — keys: tar, xslt_command; OMP only adds xslt_parameter_option (XSL parameter snippet for xslt_command) — the one real key divergen… | different: PHP does this itself | `ConfigConverterTest` |
| SET-060 | Debug settings — keys: show_stacktrace, display_errors, deprecation_warnings, log_web_service_info. | different: errors go to the log, `APP_DEBUG` shows them to a developer | `ConfigConverterTest` |
| SET-061 | Logging settings — keys: log_channel, log_level, log_stacks, log_daily_days, log_formatter. | different: no `log_formatter`, all others are there | `LOG_…`, `ConfigConverterTest` |
