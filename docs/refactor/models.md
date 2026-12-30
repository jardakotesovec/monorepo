# Models

In `packages/core/src/Models` and `app/Models`, enums in `Enums` beside them. `*` marks a relation to many.
Relations follow the foreign keys; `journal()` is `context_id` or `journal_id`.
`SchemaCoverageTest` checks that every table, column and relation is covered.

## Rules for all

- Settings are fields (`Model::fields()`) and read like columns. Localized ones are `Localized`: `->in($locale)`, `->best($locale)`, `->all()`.
- Filter by a field with `whereField('name', $value, ?$locale)`.
- `->value('column')` fails on models with fields. Use `->toBase()->value()` or load the model.
- `assoc_type` is a number (`Pkp\Core\Support\AssocType::models()`), written by the relation. The relation is mostly called `owner`.
- Rows of the site have `context_id` null (announcements: `assoc_id` null).
- Creation and change dates are set by Eloquent, also where the column is `date_posted`, `date_logged`, `last_modified` …
- Casts in `packages/core/src/Casts`: `CleanHtml` (rich text in a column), `KnownEnum` (numbers not in use read as null), `AsPaymentData`.
- No foreign key deletes notes, notifications, logs, attached files and vocabularies (`assoc_type`/`assoc_id`). The action that deletes their owner has to.
- Every model has a factory, except those that are made through their parent.

## Submissions

| Model | Table | Relations | Scopes, methods |
|---|---|---|---|
| `Submission` | submissions | journal, publications\*, currentPublication, funders\*, files\*, libraryFiles\*, fulltexts\*, stageAssignments\*, reviewRounds\*, currentReviewRound, reviewAssignments\*, reviewerSuggestions\*, decisions\*, tasks\*, notes\*, eventLog\*, emailLog\*, metrics\*, completedPayments\*, notifications\* | `isDraft()` |
| `Publication` | publications | submission, sourcePublication, issue, section, categories\*, contributors\*, primaryContact, citations\*, dataCitations\*, vocabularies\*, termRows\*, doi, galleys\*, files\* (media, JATS, body text), fulltexts\*, userComments\*, notifications\* | `isPublished()`; fields `keywords`, `subjects`, `disciplines`, `supporting_agencies` |
| `Contributor` | authors | publication, affiliations\*, roles\*, creditRoles\*, authorResponses\* | `name()` |
| `Affiliation` | author_affiliations | contributor, organization | `displayName()` |
| `ContributorRole` | contributor_roles | journal, contributors\* | |
| `CreditRole` | credit_roles | contributors\* | pivot `ContributorCredit`: `$role->credit->credit_degree` |
| `Funder` | funders | submission, organization | `displayName()`; field `grants` |
| `RorOrganization` | rors | affiliations\*, funders\* | scopes `active`, `search($phrase)`; `displayName()` |
| `Citation` | citations | publication | `is_structured` is worked out on every save |
| `DataCitation` | data_citations | publication | |
| `Vocabulary` | controlled_vocabs | owner, entries\* | |
| `VocabularyEntry` | controlled_vocab_entries | vocabulary, interestedUsers\* | |
| `Doi` | dois | journal, publications\*, galleys\*, issue, reviewAssignment | scope `depositable`; `url()` |

- Keywords and the like are lists of `Pkp\Core\Support\Term` by language. Load `termRows` for a list of publications or of users with `interests`. Filter with `whereHas('vocabularies.entries', …)` or `whereHas('interestEntries', …)`.
- Contributor roles and CRediT roles share a pivot table. Change them only through `roles()` and `creditRoles()`.
- `seq` can be left out on contributors, funders, citations and data citations: they go to the end. For citations it is unique per publication.
- `dois.doi` has no unique index. Check for duplicates.

## Files

| Model | Table | Relations | Scopes, methods |
|---|---|---|---|
| `SubmissionFile` | submission_files | submission, file, revisions\*, genre, uploader, owner, dependentFiles\*, sourceFile, copies\*, variantGroup, galleys\*, reviewRounds\*, reviewAssignments\*, notes\*, eventLog\* | scope `inStage(FileStage ...)`; `supportsDependentFiles()` |
| `SubmissionFileRevision` | submission_file_revisions | submissionFile, file | written by `SubmissionFile` itself |
| `StoredFile` | files | submissionFiles\*, revisions\* | |
| `VariantGroup` | variant_groups | submissionFiles\* | |
| `Genre` | genres | journal, submissionFiles\* | scope `enabled` |
| `Galley`, in `packages/galleys` | publication_galleys | publication, submissionFile, doi | `isRemote()`, `urlId()`, scope `whereUrlId` |
| `LibraryFile` | library_files | journal, submission | `path()`. `Context::libraryFiles()` leaves out those of submissions |
| `TemporaryFile` | temporary_files | user | `path()` |

- Galleys can share a submission file. Do not delete it blindly with a galley.

## Workflow

| Model | Table | Relations | Scopes, methods |
|---|---|---|---|
| `StageAssignment` | stage_assignments | submission, user, userGroup | |
| `AutomaticAssignment` | subeditor_submission_group | journal, area (section or category), user, userGroup | |
| `Decision` | edit_decisions | submission, reviewRound, editor | scopes `recommendations(bool)`, `newestFirst` |
| `ReviewRound` | review_rounds | submission, publication, files\*, decisions\*, authorResponse, reviewAssignments\*, releasedReviews\* (what the authors may read), notifications\* | attach files with `submission_id` and `stage_id` |
| `ReviewAssignment` | review_assignments | submission, reviewRound, reviewer, doi, files\* (to read), attachments\* (uploaded), reviewForm, formResponses\*, recommendation, comments\*, lastModifiedBy, notifications\* | scopes `active`, `confirmedByEditor`; `status()`, `isConfirmedByEditor()` |
| `ReviewRoundAuthorResponse` | review_round_author_responses | reviewRound, user, contributors\* | `isConfirmed()` |
| `ReviewComment` | submission_comments | submission, reviewAssignment, author | scope `forAuthor` |
| `ReviewForm` | review_forms | journal, elements\*, reviewAssignments\* | scope `active`; `isInUse()` |
| `ReviewFormElement` | review_form_elements | reviewForm, responses\* | `possible_responses` maps number to text |
| `ReviewFormResponse` | review_form_responses | reviewAssignment, element | `response_value`: string, int or list of int. Escape texts |
| `ReviewerRecommendation` | reviewer_recommendations | journal, reviewAssignments\* | scope `active`; `isInUse()` |
| `ReviewerSuggestion` | reviewer_suggestions | submission, suggestedBy, approver, reviewer | scope `pending`; `isApproved()`, `name()` |
| `EditorialTask` | edit_tasks | submission, creator, starter, template, participants\*, notes\*, headnote, latestNote, latestReply, latestChange, eventLog\*, notifications\* | scope `open`; `status()` |
| `EditorialTaskParticipant` | edit_task_participants | task, user | |
| `EditorialTaskTemplate` | edit_task_templates | journal, userGroups\*, tasks\* | scope `usableBy($groupIds)` |
| `Note` | notes | owner, files\*, user | |
| `EventLogEntry` | event_log | owner, user, impersonatedUser | `event_type` is a `TaskLogEvent` for tasks, else a `SubmissionLogEvent` or an event of the application, see `LogEvent`. Fields name reviewers: hide them |
| `EmailLogEntry` | email_log | owner, sender, recipientUsers\* | bodies can contain sign-in links: hide them; `date_failed`: it was not sent |

## Journal and website

| Model | Table | Relations | Scopes, methods |
|---|---|---|---|
| `Site` | site | redirectJournal | `Site::current()`, `locales()` |
| `Journal` | journals | submissions\*, sections\*, categories\*, issues\*, currentIssue, customIssueOrder\*, dois\*, userGroups\*, contributorRoles\*, automaticAssignments\*, invitations\*, genres\*, libraryFiles\*, reviewForms\*, reviewerRecommendations\*, taskTemplates\*, emailTemplates\*, announcements\*, announcementTypes\*, highlights\*, navigationMenus\*, navigationMenuItems\*, userComments\*, subscriptionTypes\*, subscriptions\*, institutions\*, openPayments\*, completedPayments\*, toolRuns\* | `locales()`, `formLocales()`, `submissionLocales()`, `submissionMetadataLocales()`, `defaultSubmissionLocale()` |
| `Section` | sections | journal, reviewForm, publications\*, automaticAssignments\*, automaticEditors\* | scope `active` |
| `Category` | categories | journal, parent, children\*, publications\*, automaticAssignments\*, automaticEditors\* | |
| `Issue` | issues | journal, publications\*, submissions\*, galleys\*, files\*, doi, customSectionOrder\*, notifications\* | scopes `published`, `ordered`, `whereUrlId`; `isOpenAccess()`, `identification()`, `series()`, `urlId()` |
| `IssueGalley`, `IssueFile` | issue_galleys, issue_files | issue, file; issue, galley | `urlId()`; `path()` |
| `Announcement` | announcements | journal, type, notifications\* | scope `active`; `isActive()` |
| `AnnouncementType` | announcement_types | journal, announcements\* | |
| `Highlight` | highlights | journal | |
| `NavigationMenu` | navigation_menus | journal, assignments\*, items\* | `entries(?$below)`: one level |
| `NavigationMenuItem` | navigation_menu_items | journal, assignments\*, childAssignments\* | `builtInType()`, `displayTitle()`; `type` is a string, applications and plugins add some |
| `NavigationMenuItemAssignment` | navigation_menu_item_assignments | menu, item, parentItem | `parent_id` is an item |
| `EmailTemplate` | email_templates | journal, defaults\*, userGroups\* | `inUse($key, $journal)`, `text('subject')`, `bestLocale()`, `isAdditional()` |
| `DefaultEmailTemplate` | email_templates_default_data | | |
| `InstalledVersion` | versions | | `current()`, `number()`, scope `ofApplication` |

## People

| Model | Table | Relations | Scopes, methods |
|---|---|---|---|
| `User` | users | memberships\*, stageAssignments\*, automaticAssignments\*, reviewAssignments\*, tasks\*, temporaryFiles\*, invitations\*, notifications\*, notificationOptOuts\*, userComments\*, subscriptions\*, completedPayments\*, interestEntries\*, termRows\* | `accessIn($journal)`, `accessTo($submission)`, `isSiteAdmin()`, `name()`; field `interests` |
| `UserGroup` | user_groups | journal, stages\*, memberships\*, automaticAssignments\*, taskTemplates\* | |
| `UserGroupMembership`, `UserGroupStage` | user_user_groups, user_group_stage | user, userGroup; userGroup | scope `active`: the only definition of an active role |
| `Invitation` | invitations | journal, user, inviter | scope `open`; `isOpen()`, `hasKey($key)`. The payload has secrets |
| `UserNotification` | notifications | journal, user, owner | scopes `read`, `unread` |
| `NotificationOptOut` | notification_subscription_settings | user, journal | |
| `UserComment`, `UserCommentReport` | user_comments, user_comment_reports | journal, publication, user, reports\*; comment, user | scope `visibleTo(?$reader)` |

## Subscriptions, payments, usage, OAI

| Model | Table | Relations | Scopes, methods |
|---|---|---|---|
| `SubscriptionType` | subscription_types | journal, subscriptions\* | scopes `online`, `publiclyOffered`; `neverExpires()` |
| `Subscription` | subscriptions | journal, user, type, institutionalSubscription, completedPayments\* | scopes `grantsAccess(?$contentDate)`, `individual`, `institutional`; `hasEnded()` |
| `InstitutionalSubscription` | institutional_subscriptions | subscription, institution | scope `coveringHost($host)` |
| `Institution`, `InstitutionIpRange` | institutions, institution_ip | journal, ipRanges\*; institution | scopes `withIp($ip)`, `containing($ip)`; `InstitutionIpRange::fromText()` |
| `OpenPayment` | queued_payments | journal, user, notifications\* | scope `open`; `price()`, `isOpen()`. `payment_data` is `PaymentData` or null and has everything, the columns are there to find it |
| `CompletedPayment` | completed_payments | journal, user, item | `isWaiver()`; amounts are strings, `'12.50'` |
| `ContextMetric`, `IssueMetric`, `SubmissionMetric` | metrics_context, metrics_issue, metrics_submission | context, issue, submission, representation, file | scope `during($from, $to)` by day |
| `SubmissionGeoMetric`, `SubmissionCounterMetric`, `InstitutionCounterMetric` | metrics_submission_geo_monthly, metrics_counter_submission_monthly, metrics_counter_submission_institution_monthly | journal, submission, institution | scope `during($from, $to)` by month |
| `SubmissionFulltext` | submissions_fulltext | submission, publication | |
| `Tombstone`, `TombstoneSetObject` | data_object_tombstones, data_object_tombstone_oai_set_objects | submission, setObjects\*; tombstone, source | scope `inSet($journalOrSection)` |
| `OaiResumptionToken` | oai_resumption_tokens | | scope `valid`; prunable |

## Background work

| Model | Table | Relations | Scopes, methods |
|---|---|---|---|
| `ToolRun` | tool_runs | journal, user | one import or export: `outcome()`, `sourcePath()`, `resultPath()`; prunable |
| `ScheduledTask` | scheduled_tasks | | the last run of a recurring task |
| `QueuedJob`, `FailedJob` | jobs, failed_jobs | | written by the queue; `name()`; `error()`, `obstacle()` |

`SettingRow` and `TermRow` are read by the fields of the other models, not directly.

## Enums

- **Submission:** `SubmissionStatus`, `PublicationStatus`, `PublicationAccess`, `VersionStage`, `UpdateType`, `WorkflowStage`, `DoiStatus`, `VocabularyType`, `ContributorType`, `ContributorRoleType`, `CreditDegree`, `CitationType`, `CitationSourceType`, `CitationProcessingStatus`, `DataRelationship`, `DataIdentifierType`, `DoiCreationTime`, `IssueAssignment`, `WizardStep`
- **Files:** `FileStage` (`workflowStage()`), `GenreCategory`, `LibraryFileType`, `MediaVariant`, `ToolRunStatus`
- **Review and decisions:** `DecisionType` (`isRecommendation()`), `ReviewMethod`, `ReviewRoundStatus`, `ReviewConsideration`, `ReviewFormElementType` (`hasOptions()`), `RecommendationType`; worked out, not stored: `ReviewAssignmentStatus`
- **Tasks, logs, messages:** `EditorialTaskType`, `TaskDueInterval`, `TaskLogEvent`, `SubmissionLogEvent`, `EmailLogEvent`, `NotificationType`, `NotificationCategory`, `NotificationLevel`, `NotificationChannel`, `NotificationDelivery`; worked out: `EditorialTaskStatus`
- **Journal and people:** `Role`, `MetadataRequirement`, `PublishingMode`, `IssueAccess`, `NavigationMenuItemType`, `InvitationType`, `InvitationStatus`, `PreservationNetwork`
- **Business and usage:** `SubscriptionStatus`, `SubscriptionFormat`, `PaymentType` (`itemClass()`, `forItem()`), `UsageType` (in the application, what it counts says its `UsageTables`), `UsageFileType`; worked out: `AccessReason`, `PublicationFeeStatus`
- **What lists can be asked for:** `EditorialView`, `AuthorView`, `OwnReviewView`, `DoiFilter`, `DoiAction`, `CommentStatus`
