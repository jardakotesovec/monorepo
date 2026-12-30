# Services

What the areas of the application build on, with one example each.

```php
// PERMISSIONS (use in policies)
$user->accessIn($journal)->has(ContextPermission::ManageUsers);
$user->accessTo($submission)->has(SubmissionPermission::Decide, WorkflowStage::Review);
$user->fileRulesFor($submission)->canView($file);     // canAdd, canReplace, canUpdate, canCopy
app(AccessResolver::class)->preload($user, $submissions); // before checking a list
app(AccessResolver::class)->forget();                     // after changing roles or assignments

// ROUTES: own file in routes/api/, included in routes/api.php
// - each has ->can(...) or the middleware 'public' or 'own'
// - new id parameter: add its name to RouteServiceProvider::IDS
// - names like the address: api.journals.userGroups.index
// - lasting access: middleware [OwnerIsPresent::class, ConfirmedPassword::class]
//   423 => POST /api/v2/passwordConfirmation {"currentPassword"}, then repeat

// REQUESTS
// ApiRequest: changes() + $model->patch() for PATCH; fieldRules(Model::class)
// ListRequest: perPage() (30, at most 100); sort by id last
throw new StateConflict('already_published', __('...'));   // 409

// EMAIL (queued, encrypted, logged if about a submission)
Mail::to($user)->send(new ReviewReminder($review)->sentBy($editor)->written($subject, $body));
// new email: subclass of TemplateMail, listed in Mailables, with its text in database/data/email_templates.php and lang/en/emails.po.
// Without this text an application does not have it: OPS takes out those of the core that a server does not send
// #[Variable('...', secret: true)] for links that open something: never logged
// always Mail::to($user), not the address: language and log depend on it

// NOTIFICATIONS (in the application and by email, as the user wants)
$notifier->send(NotificationType::NewTask, $journal, $users, $submission,
    mail: fn (User $user) => new TaskNotice(...));         // unsubscribe link is added
$notifier->clear($submission, NotificationType::NewTask);
// a plugin: an enum of its own, see plugins.md
// all readers of a journal: in jobs of a few hundred, see SendBulkEmail and Audience

// HISTORY OF A SUBMISSION
$activityLog->record($submission, SubmissionLogEvent::ReviewAccepted, $actor, [
    'review_assignment_id' => $review->id,                 // always, anonymity needs it
]);                                                        // a plugin: PluginEvent and its own message
// file actions already do this through recordFile()

// AUDIT LOG (ids only, never secrets or values of settings)
$audit->record(AuditEvent::RoleRemoved, ['targetUserId' => $user->id]);

// STATISTICS OF USAGE
event(ContentViewed::file($press, $publication, $format, $file)); // the application's own event, RecordUsage writes the log
app(VisitLog::class)->add(new Visit($context, $type->value, $ids)); // what RecordUsage does, after the answer was sent
// php artisan {ojs|omp|ops}:usage:process counts the logs. What is counted where, and the columns of COUNTER: UsageTables
// Reports of COUNTER: CounterReports; other tables to download: contract Report
// a change here: sh packages/core/tests/compare/run.sh {app} --usage gives the same log to 3.6

// PEER REVIEW
$round = $openReviewRound->handle($submission, $actor);
$updateReviewRoundStatus->handle($round);                  // after anything that a round depends on
$progress->ofAll($rounds);                                 // ReviewRoundProgress: status by id, without saving
$review = $assignReviewer->handle($round, $reviewer, [], fileIds: null, actor: $actor, notice: null);
ReviewAction::Confirm->isPossible($review);                // what can be done now; the actions check it with a lock
ReviewEditors::of($submission);                            // who is told about reviews
// Letters that somebody edits before sending: LetterDraft for GET .../letter, trait WritesNotice in the request,
// Notice in the action

// UPLOADS: POST .../uploads gives an id, sent later as uploadId
$upload = $uploads->find($id, $user);                      // only one's own
$addSubmissionFile->handle($submission, $upload, FileStage::Submission, $actor, $attributes, $owner);
// also ReviseSubmissionFile, CopySubmissionFile, UpdateSubmissionFile, DeleteSubmissionFile

// PRIVATE FILES
$download->send($path, $user->fileRulesFor($submission)->nameFor($file), $type, $inline);
// never use $file->name directly: it can tell who wrote or reviewed

// PUBLIC IMAGES (covers): check the type against PublicFiles::IMAGE_TYPES first
$value = $publicFiles->add($journal, $upload, 'cover');    // store $value in the setting
$publicFiles->describe($journal, $value);                  // for the API; also url(), delete()

$publicFiles->in('announcements')->replace($owner, $current, $new, 'image', $actor);   // the old one goes after the commit

// ISSUES
$publishIssue->handle($issue, $actor, makeCurrent: true, notifyReaders: false);
$unpublishIssue->handle($issue, $actor);

// WHAT READERS SEE (nothing is loaded later; ask Access whether a galley can be opened)
$issues = $issueList->of($journal, published: true)->paginate($journal->items_per_page);
$sections = $issueContents->forReaders($issue, preview: false);          // IssueSection: section, articles, showsAuthorsOf()
$publication = $articles->find($journal, 'my-path', $version);           // may be unpublished: check it
$page = $articles->page($publication);                                   // ArticlePage: galleys, versions, doi, isOutdated()
$articles->latest($journal); $articles->inCategory($category);           // builders
$announcementList->forReaders($journalOrSite);
$masthead->current($journal); $masthead->history($journal); $masthead->reviewers($journal, 2025);
$menu->in('primary', $journalOrSite, $reader);                           // MenuEntry: title, url, children
CustomPage::at('about/team', $journalOrSite);                            // null if there is none

// EDITORIAL WORKFLOW
$possible = DecisionOptions::of($user, $submission);                     // list of PossibleDecision: type, obstacle(), authors(), files()
$recordDecision->handle($submission, DecisionType::Accept, $editor, new DecisionInput(toAuthors: $letter, files: $files));
$moveToStage->handle($submission, WorkflowStage::Production, $actor);    // without a decision
$assignParticipant->handle($submission, $user, $group, recommendOnly: null, canChangeMetadata: null, actor: $actor);
AssignedAuthors::of($submission, WorkflowStage::Review);                 // who gets what is for the authors
User::query()->inRole($journal, ...Role::deciding());                    // can sign in and have the role now
$removeParticipant->handle($assignment, $actor);                         // last_author; asks for an editor if none is left
$createTask->handle($submission, $stage, new TaskInput(title: '…', text: '<p>…</p>', participantIds: [1, 2]), $creator);
$lists = new EditorialSubmissions($user, $journal);                      // of($view), filter(), paginate(), counts()
new EditorialNotices($user)->of($submission);                            // what to do next, for submissions from paginate()

// SUBMISSIONS AND VERSIONS
$submission = $startSubmission->handle($journal, $user, $group, $section, 'en', ['en' => 'On moss']);
$submitSubmission->handle($submission, $user, agreedToCopyright: true);
$version = $createVersion->handle($publication, VersionStage::VersionOfRecord, isMinor: false, actor: $actor);
$found = $publishingCheck->check($publication, $user);                   // problems and warnings
$publishPublication->handle($publication, $actor);                       // or SchedulePublication, UnpublishPublication
$markPublicationChanged->handle($publication, $actor);                   // after changing what belongs to a version
// An action that checks the state of a submission first takes the trait LocksSubmission: $this->lock($submission)

// SEARCH AND ORDER BY FIELDS OF A LIST: trait QueriesFields

// ACCOUNTS AND INVITATIONS
$assignRole->handle(...); $endRole->handle($membership, notify: true);
$address = $inviteReviewer->handle($review);               // with a key if the journal wants it
$signIn->handle($user, withPassword: true);                // false for links

// WHO CAN READ, WHAT IT COSTS (once per request; for lists prepare() first)
$decision = $access->toGalley($galley, $user, $request->ip());           // granted, reason, articlePrice, issuePrice
$reader = $access->of($request, $journal)->prepare($publications); $reader->toArticle($publication);
$access->isFeeDue($submission);                                          // the author still has to pay
$fees->dueFor($submission);                                              // how much, or null
$requestPublicationFee->handle($submission);                             // asks the authors

// PAYMENTS: ask, then fulfil. A second call gives the same payment
$open = $requestPayment->handle($journal, $payer, PaymentType::PurchaseArticle, $submission->id, $price, $returnUrl);
$payment = $fulfillPayment->handle($open->id, $method);

// DOIS: assigned by listeners. By hand:
$doiAssigner->assignTo($publication, $actor);                            // list of DoiProblem

// USAGE: whoever sends a public page or file says so
event(ContentViewed::abstract($journal, $publication));
event(ContentViewed::galley($journal, $publication, $galley, $file));    // also homepage(), issue(), issueGalley(), jats()

// SEARCH
UpdateSearchIndex::dispatch($submission->id);                            // after a change without an event
$engine->search(new SearchQuery($context, text: 'turtles'), $page, 25);  // ids of public articles
$finder->matching($query, $journal, $user, 'silva 12');                  // for staff; keeps authors from reviewers
$finder->matchingTitle($query, $journal, 'moss');                        // for authors and reviewers
SearchPhrase::words($phrase); SearchPhrase::containing($word);           // for a LIKE of its own

// FILES FOR SPREADSHEETS
if (Csv::isWanted($request)) { return Csv::download('payments', $header, $rows); }

// ADDRESSES FOR OTHER SYSTEMS, without a language
$urlGenerator->forAnyLanguage(fn () => url('journal/article/view/1'));

// PAGES THAT SITE AND JOURNAL BOTH HAVE
Page::here('login'); Page::of($journal, 'login'); Page::review($journal, $review);
redirect()->away(Page::local($request->input('source')) ?? $default);   // not to()

// JATS AND PDF
app(JatsArticle::class)->of($publication);        // the uploaded file, else compose() from the metadata
new HtmlContent($xmlBuilder)->group('abstract', $html);   // rich text as elements of JATS
PdfDocument::fromHtml(view(...)->render(), $title);       // escape what users wrote

// ORCID: null if it is switched off or this is a test installation
OrcidSettings::active($journal);

// EVENTS: app/Events, dispatched inside the transaction
// carry a link: InvitationSent, PasswordResetRequested => ShouldBeEncrypted, never log
```

**Tests that fail when something is forgotten**
- `ChecksApplication`: a route without authorization, in every application.
- `FormsTest`: a form without the token.
- `ChecksHostileValues`: a page that lets a script from the database run.
- `RouteIdsTest`: an id parameter without a pattern.
- `SchemaCoverageTest`: a model without a factory, a foreign key without an index.
- The test of `MergeUsers`: a new foreign key to `users` must be in `MOVED`, `MOVED_ONCE` or `DELETED`.
- The test of `SettingsGroups`: a new field of the journal must be in a group.

**Test helpers**
- `userWithRole()`, `giveRole()`, `assign()`, `ActsAsSiteAdmin`, `ReadsAuditLog` (`collectAuditLog()`, `assertAudited()`),
  `ReadsSentMail`.
- `queriesOf(fn () => …)` gives the queries that something sends, `assertSameQueries($url, $addMore)` fails if a longer list
  needs more of them.
- `WorkflowTestCase`: a journal as after the installation, with its people. `submit()`, `decide()`, `ask()` and
  `review()` go through the API. `keepFrom($user, 'Quillfeather')` searches every answer and every email for what this
  person must not know.
- `AccessTest` calls every address below a submission as each of its people. A new one has to be added to the lists there,
  if not everybody in the editorial team can use it.
- Single area: `DB_DATABASE=<yours> tests/run.sh --filter=X`.

**Files of a submission in a resource**: `SubmissionFileResource` asks the submission what the reader may see. Files that
were not loaded through `$submission->files()` need `->each->setRelation('submission', $submission)`, or the request fails as
soon as there are two of them. So test lists with two files.
