# Plugins

A plugin is a Laravel service provider with a `plugin.json`, in `plugins/{name}`.

A complete one to begin with is `tests/fixtures/example-plugins/funding`: grants of submissions, with a field of the
publication that authors are asked for, a step of the wizard, a table, an API, a permission, a tab, a page in the menu, a column and a filter in
the list of submissions, a block on the page of the article, the field in the search and in the JATS XML, an email, a
notification, a daily job, a listener in the queue, a command and settings. It is tested, so it works with the platform
as it is now.

    cp -R tests/fixtures/example-plugins/funding plugins/funding
    php artisan migrate
    npm run build:plugin plugins/funding

Then switch it on under Settings, Website, Plugins. For a plugin of your own, change the name, the namespace, the keys of
the messages, the table and the key of the email.

    plugins/funding/
        plugin.json
        src/FundingPlugin.php        the provider
        routes/api.php               /api/v2/journals/{journal}/plugins/funding/…, for users who are signed in
        routes/api-public.php        the same, for everybody who can visit the journal
        routes/web.php               /{journal}/…
        resources/views              view('funding::…')
        lang/en/*.po
        database/migrations
        tests/                       see "Tests"
        dist/                        built scripts and styles

`plugin.json`:

    {
        "name": "funding",
        "title": "plugins.funding.title",
        "description": "plugins.funding.description",
        "version": "2.0.0",
        "namespace": "Funding\\",
        "provider": "FundingPlugin",
        "settingsName": "fundingplugin",
        "siteWide": false,
        "enabledByDefault": false,
        "scripts": ["dist/editorial.js"],
        "styles": [],
        "siteScripts": ["dist/site.js"],
        "siteStyles": ["dist/site.css"]
    }

Only `name`, `title`, `version`, `namespace` and `provider` are needed. The title and the description are keys of
messages in `lang`. Without `settingsName` the settings are stored under the name without hyphens and with `plugin` at the
end, here `fundingplugin`.

`scripts` and `styles` are for the editorial interface, `siteScripts` and `siteStyles` for the public pages. They are
sent from `/build/plugins/{name}/…`, only files with these types below `dist`. A theme has a `"parent"` too, see
[public-site.md](public-site.md).

The provider:

    final class FundingPlugin extends Plugin
    {
        public static function settings(): array
        {
            return [Field::boolean('grants_required')->default(false)];
        }

        public function boot(): void
        {
            $this->addFields(Submission::class, Field::string('project_code')->rules('max:50'));
            $this->listen(PublicationPublished::class, DepositFunding::class);
            $this->extend(ArticleBlock::class, FundingBlock::class);
        }
    }

## Where it is switched on

Providers of all installed plugins are booted. Fields, listeners, contracts and
routes added with the methods of `Plugin` take effect only for journals in which
the plugin is enabled. In a queued job that is the journal the job belongs to.
So do not test "am I enabled" in `boot()`: there is no journal yet. A command has none either, so it works for a journal
in `app(CurrentJournal::class)->run($journal, fn () => …)`, and so does a test that calls a class directly.

Managers switch a plugin on in the settings of the website, a plugin with `siteWide` is switched on by administrators
of the site.

## Settings

The form is made from the fields of `settings()`:

    Field::string('greeting')->localized()->label('plugins.funding.greeting')->description('plugins.funding.greeting.description'),
    Field::string('mode')->options(['test' => 'plugins.funding.test', 'live' => 'plugins.funding.live'])->default('test'),
    Field::string('api_key')->encrypted()->hidden()->rules('required'),

`label()`, `description()` and `options()` take keys of messages. Options are a select, and in a `list` checkboxes. A
`list` without options needs rules for its items, `Field::list('hosts', ['string'])`, and is written one value per line. A
`list` that is `ordered()` keeps the order in which its options are chosen, and one that is `open()` may hold values that are
not among the options, e.g. those of a plugin that is off. `multiline()` is a larger field, `color()` a colour, and
`onlyIf('mode', 'live')` shows a field only with that value of another. A `hidden()` setting can be entered but is never shown again; with `readOnly()` too it is not in the form at all. What
does not fit into such a form is a component of the plugin in a settings tab. `checkSettings()` of the provider refuses
values that do not fit together, e.g. a key that is needed only while something is switched on. In `routes/api.php` the address
`settings` is taken.

The provider reads them with `$this->setting('mode')`, other classes with
`app(PluginManager::class)->settings('funding', $journal)->get('mode')`. They are cached: after changing the table
`plugin_settings` by hand, run `php artisan cache:clear`.

## Data of its own

One value that belongs to a submission, publication or something else of the core is a field, see `addFields()`. In PHP it
is `$publication->getAttribute('funder_role')`, in the API `funderRole`. `rules()` are for the value alone, because drafts
are saved while somebody writes. What is needed, maybe only together with another value, is said by listeners to
`CheckingSubmission`, `CheckingPublication` and `CheckingMetadata`, which share a method in the example.

The native XML takes the fields of articles, versions, contributors, galleys and issues along to a journal that has the
plugin too. A table of the plugin is not in it.

For more, make a table in `database/migrations`, with a foreign key that deletes the rows with what they belong to, and a
model that extends `App\Models\Model`:

    Submission::resolveRelationUsing('grants', Grant::of(...));

With this relation an address finds only the grants of its submission, and `->can()` asks the policy of the submission:

    Route::patch('submissions/{submission}/grants/{grant}', 'update')
        ->can('updateFunders', 'submission')->whereNumber('grant')->name('submissions.grants.update');

Requests extend `ApiRequest`, or `ListRequest` for a list in pages, and answers are a `Resource`. A list over many
submissions starts from `EditorialSubmissions`, or it shows what its reader may not see.

## Actions, history and notifications

An action is a class like those in `app/Actions`, and its route has `->can('confirmGrants', 'submission')`, see
[permissions.md](permissions.md#extending-it). In its transaction it can write into the history of the submission, with a
message of the plugin and values for that:

    $log->record($submission, SubmissionLogEvent::PluginEvent, $actor,
        ['data' => ['funder' => $grant->funder]], 'plugins.funding.log.grantConfirmed');

Everybody who may open the history can read this: never write there who reviews.

Notifications are the cases of an enum that implements `NotificationKind`, made known with `addNotifications()`. Users find
those with a `category()` among their preferences, in journals that use the plugin. The numbers are stored, so they never
change and have to be your own: take a large one. In the API the name is `funding:grantConfirmed`.

    $notifier->send(FundingNotification::ReportDue, $journal, AssignedAuthors::of($submission), $submission,
        mail: fn (User $author) => new GrantReportDue($submission, $grant));

## Emails

A subclass of `App\Mail\TemplateMail`, or of one that has values already, such as `SubmissionMail`, made known with
`addMail()`:

    #[MailType(
        key: 'FUNDING_REPORT_DUE',
        name: 'plugins.funding.mail.reportDue.name',
        description: 'plugins.funding.mail.reportDue.description',
        groups: [MailGroup::Other],
        to: [Role::Author],
        subject: 'plugins.funding.mail.reportDue.subject',
        body: 'plugins.funding.mail.reportDue.body',
    )]
    final class GrantReportDue extends SubmissionMail

A method with `#[Variable('key of its description')]` is a placeholder of the text, `{$reportDue}`. Managers find the email
among the others and can change its text. Nothing has to be installed.

## What can be extended

| To | Use |
|---|---|
| store more about a submission, publication, contributor, user, journal … | `addFields()`. Stored, validated, copied to new versions, in the API and its documentation |
| do something when something happens | `listen()` to an event of `app/Events`, with a closure or a class that has `handle()`. The class can implement `ShouldQueue`, `ShouldQueueAfterCommit` or `ShouldHandleEventsAfterCommit`, as in Laravel |
| change data on its way, or add a check | events whose object can be changed; see "Events" |
| add endpoints | `routes/api.php` with policies as in core, `->can(…)` on every route; `routes/api-public.php` for guests |
| add public pages | `routes/web.php` |
| settings of the plugin | `settings()`. The API and the form follow from it |
| offer a galley viewer, payment method, report, export, DOI agency, block … | `extend()` one of the contracts in `app/Extensions/Contracts` |
| send an email with a template | a subclass of `App\Mail\TemplateMail`, made known with `addMail()`, see [Emails](#emails) |
| add values to emails, or stop one | `listen()` to `MailComposing`, or to `MessageSending` of Laravel with `TemplateMail::behind($event)` |
| add a block to the home page, an article or the bottom of all pages | `extend()` with `HomepageBlock`, `ArticleBlock`, `SidebarBlock`; managers choose it in the options of the theme or the sidebar |
| show something at another place of a public page | `$this->fill('article.main', view: 'crossref::cited-by', data: fn (…) => …)`, see "Slots" |
| add tags to the head of public pages, or change colours and fonts | `listen()` to `HeadComposing` |
| an interactive part of a public page | `siteScripts` with `pkp.islands.add()`, see [public-site.md](public-site.md) |
| change how public pages look | a theme: a plugin whose provider extends `App\Website\Theme` |
| permissions | an enum, `grant()` and `Gate::define()`, see [permissions.md](permissions.md#extending-it) |
| tell users, as they want to be told | `addNotifications()` and `Notifier`, see [above](#actions-history-and-notifications) |
| write into the history of a submission | `ActivityLog` with `SubmissionLogEvent::PluginEvent` |
| filter the lists of submissions | `extend()` with `SubmissionFilter` |
| ask authors for something before they submit | `addPublicationFields()` or `addWizardSection()` of `pkp.registry`; for a step of its own `extend()` with `SubmissionStep`, see [below](#steps-of-the-wizard) |
| find articles by more texts | `listen()` to `SearchComposing` |
| commands | `$this->commands([ListReports::class])`, as in Laravel |
| recurring work | `repeat('name', 'daily', fn (Journal $journal) => …)` in the provider: once for each journal that uses the plugin. `schedule()` for what belongs to the site |
| the editorial interface: pages, menu, columns, actions, tabs, forms | `scripts` with `pkp.registry`, see [below](#scripts-for-the-editorial-interface) |

## What is there now

Events of `app/Events`, for `listen()`:

| Event | |
|---|---|
| `SubmissionFileAdded`, `SubmissionFileRevised`, `SubmissionFileUpdated`, `SubmissionFileDeleted` | `$file`, `$actor` |
| `SubmissionSubmitted` | `$submission`, `$actor`. It has its editors already |
| `SubmissionStageChanged` | `$submission`, `$from`, `$actor` |
| `SubmissionDeleted`, `PublicationDeleted`, `IssueDeleted` | the model with its last values, `$actor`. It cannot be loaded again: a queued listener takes the values it needs |
| `ParticipantAssigned` | `$assignment`, `$actor` |
| `DecisionRecorded` | `$decision`, also a recommendation, which is not for authors |
| `PublicationPublished`, `PublicationScheduled`, `PublicationUnpublished` | `$publication`, `$actor`. The status of the submission is up to date |
| `PublicationVersionCreated`, `PublicationChanged` | `$publication`, `$actor`. A changed version can be online. `$publication->wasChanged('funder_role')`, without a queue |
| `CheckingSubmission`, `CheckingPublication` | `$problems->add('keywords', '…')` keeps a draft from being submitted or a version from being published. `$warnings` of a version only warn |
| `CheckingMetadata` | the same for a change of the metadata of what was submitted. `$publication` is as it would be. Problems that were there before do not count, unless the property is in the request |
| `SearchComposing` | `$event->add($text)` puts a text, or one for each language, into the search index of the `$article`. If it is not a field of the version, `UpdateSearchIndex::dispatch($submissionId)` after a change |
| `ReviewRoundOpened` | `$round`, `$actor` |
| `ReviewerAssigned`, `ReviewRequestAnswered`, `ReviewSubmitted`, `ReviewAssignmentChanged`, `ReviewerWithdrawn` | `$review`, `$actor`. After `ReviewerWithdrawn` the review may be deleted. They tell who reviews: never pass them on to authors |
| `IssuePublished`, `IssueUnpublished` | `$issue`, `$actor` |
| `IssueCreated` | `$issue`, `$actor` |
| `IssueChanged` | `$issue` |
| `SubmissionImported`, `IssueImported` | `$submission`, `$issue`, `$actor`. All of its versions are there, `PublicationPublished` does not come for them |
| `PaymentReceived` | `$payment` |
| `ContentViewed` | somebody opened a page or a file. `ContentViewed::galley($journal, $publication, $galley, $file)` |
| `NotingJournalIdentity` | `$published`, an issue or a version that gets the names of the `$journal` of this day and is saved afterwards |
| `ListingCitationStyles` | `$styles`, those that the editor of the text of an article offers in `$journal` |
| `JatsComposing` | `$document`, a `DOMDocument` that can be changed, and `$article`. The JATS XML made from the metadata, not a file that somebody uploaded |
| `AnnouncementSent` | `$announcement`, `$actor`: readers are told |
| `CommentPosted`, `CommentReported` | `$comment`, `$report` |
| `UserRegistered`, `AccountCreated` | `$user`, `$journal` |
| `RolesEnded`, `MastheadVisibilityChanged` | the groups or the membership |
| `UsersMerged` | `$merged` is about to be deleted. Listen without a queue and move what the plugin keeps about users |
| `JournalCreated`, `JournalAvailabilityChanged` | `$journal` |
| `JournalDeleting` | the last moment to read from the journal or to delete what has no foreign key to it. Not for `listen()` if the plugin is off in that journal but still has data: use `Event::listen()` |
| `PluginSettingsChanged` | `$plugin`, `$journal`: a manager switched it on or saved its settings, e.g. to check a new account in the queue. The answer to the manager can be a setting that is `readOnly()`, see `plugins/publication-facts-label` |
| `HeadComposing` | `$head->meta('citation_…', …)`, `link()`, `cssVariable()`; `$journal`, and `$page`, the name of the route |
| `MailComposing` | `$mail`, and `$values->set('name', '…')` for the placeholders |
| `InvitationSent`, `PasswordResetRequested` | carry a link that opens an account. A queued listener implements `ShouldBeEncrypted`; never log or store them |

## Scripts for the editorial interface

`resources/js/editorial.js` of the plugin changes the interface while it starts:

    import FundingReport from './FundingReport.vue';
    import FundingCell from './FundingCell.vue';

    const {registry, modules} = pkp;

    registry.registerComponent('FundingCell', FundingCell);

    // A page at /{journal}/plugins/funding/report, with an entry in the menu
    registry.addPage({
        path: 'funding/report',
        title: 'plugins.funding.report',
        component: FundingReport,
        requires: {permission: 'viewStatistics'},
        menu: {label: 'plugins.funding.report', parent: 'statistics'},
    });

    // A field in a form that is there already
    registry.extendForm('publicationTitleAbstract', (form, {publication}) =>
        form.addFieldTextArea('funderRole', {
            label: modules.useLocalize.useLocalize().t('plugins.funding.role'),
            isMultilingual: true,
            value: {...publication.funderRole},
        }),
    );

    // Or fields in a tab of the version, and in a section of the wizard with what authors read again before they submit
    registry.addPublicationFields({
        name: 'funderRole',
        label: 'plugins.funding.role',
        wizardStep: 'details',
        addFields: (form, {submission, publication}) => form.addFieldTextArea('funderRole', {…}),
    });

    // Or a component that saves by itself, in a step that the plugin has added
    registry.addWizardSection({
        step: 'funding:grants',
        name: 'grants',
        label: 'plugins.funding.grants',
        component: GrantsOfSubmission,
        reviewComponent: GrantsReview,
    });

    // One more entry in the menu of each version of a submission
    registry.addPublicationTab({tab: 'grants', label: 'plugins.funding.grants', component: GrantsOfSubmission});

    // A column in the lists of submissions. The API of the plugin gives the rows of all that are shown in one request
    registry.addSubmissionColumn({
        name: 'grants',
        label: 'plugins.funding.grants',
        component: GrantsCell,
        path: 'plugins/funding/grants',
    });

    // One more column in another table
    registry.storeExtendFn('categoryManager', 'getColumns', (columns) => {
        const {t} = modules.useLocalize.useLocalize();
        return [...columns, {header: t('plugins.funding.grants'), component: 'FundingCell'}];
    });

`npm run build:plugin plugins/funding` builds it to `dist/editorial.js` and, if there are styles, `dist/editorial.css`,
which `plugin.json` names under `scripts` and `styles`. With `-- --watch` it builds again after each change. The plugin
needs no `package.json` and no configuration.

- **`pkp.registry`** has `registerComponent`, `registerDirective`, `addPage`, `extendForm`, `addPublicationFields`, `addWizardSection`, `addPublicationTab`, `addSubmissionColumn`, `storeExtendFn` (change the result of a
  function), `storeExtend` (add state of its own), `storeAddFn` and `getPiniaStore`.
- **`pkp.modules`** has Vue, Pinia, the router and the composables, e.g. `pkp.modules.useFetch.useFetch`. The components
  of the library are known in templates with the prefix `Pkp`: `<PkpButton>`, `<PkpTable>`. Both lists are in
  `resources/js/editorial/plugins/modules.js`. `import {ref} from 'vue'` gives the Vue of the application.
- **`extendForm(id, (form, context) => …)`** can add fields, groups and pages, also after waiting for a request. The names
  of the fields are those of the API. The context has what the form is about, e.g. `submission` and `publication`. The ids
  are in the names of the stores, without `builtForm_` or `settingsForm_`: `publicationMetadata`, `wizardDetails`,
  `contributor`, `galley`, `category`, `section`, `reviewSetup`.
- **`addPublicationTab()`** gives its component `submission` and `publication`. `isShown({submission, isEditorial})` can hide it,
  also with `addPublicationFields()`. More below the fields, such as a button: `getPrimaryItems` of the store `workflow`, called
  with `{selection, submission, publication}`, where `publication` is null until it is loaded.
- **The wizard of authors**: see [below](#steps-of-the-wizard).
- **Lists and forms** of your own: `<PkpItemTable>` is a table with actions, `useSubmissionParts(path)` loads a list of an API
  of the plugin and has the form and the question before deleting; `useConfirmedRequest` asks before any other action. A text goes into a message with HTML only through
  `html.escapeHtml()`.
- **`addSubmissionColumn()`** asks `path` with `submissionIds` and gives the component the submission as `item` and the entries
  with its `submissionId` as `rows`. The API must not tell more than its reader may know, see [above](#data-of-its-own).
- **What can be extended here?** On any page, in the console of the browser:
  `pkp.registry.storeListExtendableFns('categoryManager')`. The name of a store is in its file, `…Store.js`. If there can
  be several on a page, the name says which one: `fileManager_SUBMISSION_FILES`, `builtForm_userAccount`,
  `settingsPage_website`, `tabbedPage_payments` (the tabs of a page with lists), `tabbedPage_tool_native` (those of a tool
  for import and export). The menu is the store `menu`.
- **Messages** of the plugin are all there, `t('plugins.funding.report')`. The build finds those of the application
  that the scripts use, and warns of keys that do not exist.
- **Mistakes** of a plugin are in the console with its name. The page works on without it.
- `width: 'wide'` or `'full'` of `addPage()` gives a page with a large table more room.
- `requires` only hides a page. The API protects the data, with a policy.

### Steps of the wizard

The steps come from the server, what is in them from the browser. Those of the core are in `App\Enums\WizardStep`: `files`,
`details`, `contributors`, `editors`, `reviewerSuggestions` if the journal uses them, and `review`. One of the plugin is a
class with the contract `SubmissionStep`, made known in `boot()`:

    $this->extend(SubmissionStep::class, FundingStep::class);

It has a name, a label, the text at its beginning, and says before which other step it comes: `WizardStep::Review` is the
end. `isFor($submission)` leaves it out, e.g. in some sections. The API and the scripts know it as `funding:grants`.

A step is empty until the script of the plugin puts sections into it, `addPublicationFields()` with this `wizardStep` or
`addWizardSection()`. Both can add to the steps of the core too. `submission` and `publication` are given to the components.
What somebody types into the fields is saved by the wizard, a component saves by itself.

What is needed is said by a listener to `CheckingSubmission`, `$problems->add('grants', '…')`. It is shown at the field or
above the component with this name, in one language as `funderRole.en`. `properties()` of the step names them for the API.

For more, e.g. to take a section away or to change the order, extend `getStepSections` and `getReviewPanels` of the store
`submissionWizardPage`.

If the plugin is switched off while somebody is writing, the draft stays and the author begins at the first step.

## Slots

Places on the public pages. The closure for the data gets what the slot gives as named arguments, and returns the
variables of the view, or null to show nothing. It loads what the view shows. Without a closure the view gets what the
slot gives.

| Slot | Gives | Where |
|---|---|---|
| `article.summary` | `article` (a publication) | below an article in every list |
| `article.actions` | `article` (an `ArticlePage`) | below the download button of an article |
| `article.sidebar` | `article` | after the blocks at the side |
| `article.main` | `article` | after the summary, before the references |
| `article.reference` | `citation` | after each reference |
| `article.footer` | `article` | below the article, e.g. other articles. `<x-article.recommended>` shows a list |
| `issue.header` | `issue` | below the description of an issue |
| `home.before` | | above the blocks of the home page |
| `search.form` | `form` (a `SearchForm`) | at the end of the filters of the search |
| `search.results.before` | `form`, `results` | above the results of a search |
| `login.before`, `login.after`, `register.before`, `register.after` | | around the form |
| `site.footer` | | at the end of all pages |
| `galley.footer` | | at the end of a page that a full text fills. Only what lies over the page has room there |

A slot in a list is called once for each entry: there the data must not query.

Services, from the container:

| Service | For |
|---|---|
| `EditorialSubmissions` | the submissions that a user works on: `of()` in one of their lists, `withKnownAuthors()` without those they review anonymously, `lazily()` one after the other for something long |
| `SubmissionFinder::matching()` | the search in submissions, without telling reviewers who wrote what |
| `Notifier::send()`, `clear()` | telling users in the application and by email, as far as they want to know |
| `ActivityLog::record()` | the history of a submission |
| `Uploads::find()`, `Uploads::fromDisk()`, `PublicFiles::add()`, `Download::send()` | taking over an upload or a file that the plugin made, storing an image for everybody, sending a private file |
| `SendInvitation` | links with a key |
| `App\Xml\XmlBuilder`, `Markup`, `XmlDocument` | writing XML, also a file of any length (`XmlBuilder::toFile()`), titles with their markup, reading what a service answers, and checking against an XSD or DTD of the plugin. Nothing is loaded from the internet |
| `Languages::toBibliographic()`, `toBcp47()` | codes of languages for others |
| `PublicIdentifiers::of()` | the URN and similar numbers of an article, galley, file or issue |
| `$user->accessIn($journal)`, `accessTo($submission)`, `fileRulesFor($submission)` | what somebody may do. Use them in policies |

A file of a submission leaves the server under `fileRulesFor()->nameFor($file)`: its own name can tell who wrote or
reviewed.

Contracts for `extend()`, in `app/Extensions/Contracts`:

| Contract | |
|---|---|
| `PaymentMethod` | `begin()` says where the payer goes or what they do. It is asked for on each view of the page if the method is not online, so there it changes nothing. When the money is there: `FulfillPayment::handle($id, $this)`, as often as the provider calls, then lead the payer to `route('payment.show', [$journal, $id])`. If the provider holds the money back: `AnnouncePayment::tellJournal()`. If it fails: throw `PaymentFailed`. Example: `plugins/paypal` |
| `DoiRegistrationAgency` | says for which types it registers, why it cannot (e.g. no account), what its XML of some DOIs is, and `deposit()`s one article or issue at a time in the queue. The receipt says registered or waiting. `DepositRefused` is final, its message is for managers; any other exception is tried again. The page of the DOIs gets title, errors and actions from the core |
| `ChecksDeposits` | for an agency that answers later: `check()` is asked again and again until there is an answer |
| `PublicIdentifier` | another number of articles, galleys, files and issues than the DOI, e.g. a URN: how it is made, checked and resolved. Its values are in a field of the plugin with the same name. Uniqueness, the API `identifiers`, showing it to readers and the native XML are done by the core. Example: `plugins/urn` |
| `HomepageBlock`, `ArticleBlock`, `SidebarBlock` | `key()`, `title()`, `view()`, and `data()`, which is called only where the block is chosen |
| `GalleyViewer` | shows full texts of a type of file in the page. The view gets the address of the file |
| `SubmissionStep` | one more step for authors before they submit, see [Steps of the wizard](#steps-of-the-wizard) |
| `SubmissionFilter` | a filter in the lists of submissions of editors and authors: `options()` to choose from, none if it is not for this user, and `apply()` to the query. Reviewers never have it, because it could tell them who wrote what |
| `SearchEngine` | another place for the search index, chosen with `SEARCH_ENGINE` |
| `TextExtractor` | gets the text out of a type of file for the search |
| `ImportExportTool` | brings content in or takes it out as a file, see "Tools for import and export" |
| `Report` | a table about the journal as a CSV file, see "Reports" |
| `OaiFormat` | a metadata format for harvesters. `ArticleMetadata` has the parts in all languages |

`MenuItemType` is something that a menu of the website can link to.

An endpoint of a plugin that gives lasting access to something takes the middleware `OwnerIsPresent` and
`ConfirmedPassword`, as API tokens do. Ids in its addresses need `whereNumber()`, unless the parameter is in
`RouteServiceProvider::IDS`.

Plugins that come with the application, as examples: `citation-styles` (settings, a slot, pages and a script),
`pdf-viewer` (a contract), `recommend-by-author` and `recommend-by-similarity` (a slot with a query),
`native` and `users-xml` (tools for import and export), `crossref` and `datacite` (registration of DOIs), `doaj` (a service
with a queue, a list of its own in the editorial interface, an export), `pubmed` (an export), `articles-report`, `reviews-report` and `subscriptions-report` (reports),
`google-analytics` (a service for the pages of readers, with consent), `publication-facts-label` (settings of 3.6, a daily job that
asks other services and tells the manager in the settings what it found), `urn` (public identifiers, one
more part on the page of a submission). `dist` of a plugin can be
written by hand, as in `citation-styles`: a small script needs no build.

## Tools for import and export

A tool implements `ImportExportTool` and has one or more operations, each an `Import` or an `Export`. From that follow its
page under Tools, its place in the API and its commands. It says what a user needs besides the permission to import and
export, and which options there are (`Field`s, as for settings).

```php
final class IssueList extends Export
{
    public function name(): string { return 'issues'; }
    public function title(): string { return __('plugins.importexport.example.issues'); }
    public function extension(): string { return 'csv'; }
    public function selects(): Selection { return Selection::Issues; }

    public function run(Run $run): void
    {
        $file = fopen($run->target(), 'w');
        foreach ($run->selection()->lazyById(100, 'issue_id') as $done => $issue) {
            fputcsv($file, [$issue->id, $issue->identification()], escape: '');
            $run->report->item(__('issue.issues'), $issue->identification(), $issue->id);
            $run->progress($done + 1);
        }
        fclose($file);
    }
}
```

- It runs in the queue, however long it takes, and can be started again if the server stops. `progress()` after every
  record keeps other workers away.
- An import runs in one transaction. `$run->report->error('…', 'where')` lets it go on to find the other errors, and in the
  end nothing of the file came in. `warning()` is for what was left out. Texts are for managers, so no message of an
  exception. `RunFailed` stops at once. If the operation is not `isAllOrNothing()`, every record has to be complete by
  itself, and the same file must not add anything twice.
- Read and write streams: `App\ImportExport\Xml\RecordReader` gives the records of an XML file one by one, with large contents in
  files, and `XmlBuilder::toFile()` writes one. DTDs are refused, nothing is loaded from elsewhere. `XmlBuilder::instruction()` and
  `RecordReader::instruction()` are for what the format has no place for, `Languages::renamed()` for codes of languages in old files.
- Accounts and roles: `CreateAccount` takes a password that another installation encrypted, `AssignRole::forPeriod()` gives
  a role for a time that may be over.
- Only the person who started it sees the run and its file, for a week. The rights are asked again when it begins. What a
  manager may not see of a submission is left out of a file for them: `$run->user->accessTo($submission)`, unless `inConsole`.

| | |
|---|---|
| `GET tools` | the tools with their operations and options |
| `GET tools/{tool}/operations/{operation}/choices` | what can be exported, with `search` and the filters that the answer names in `filters` |
| `POST tools/{tool}/runs` | `operation`, and `uploadId` or `ids` or `all: true`, and `options` |
| `GET toolRuns/{id}` | `status` (`waiting`, `running`, `done`, `failed`), `progress`, `messages`, `items`, `result` |
| `php artisan ojs:tools {journal}` | what there is |
| `php artisan ojs:import {tool} {journal} {file} [--user=] [--option=name=value]` | at once, without the queue |
| `php artisan ojs:export {tool} {journal} {file} [operation] [ids…]` | the same |

## Reports

A report implements `Report`: a name, title and description, who may have it, options (`Field`s, as for settings) and the
lines. From that follow its place on the page of the reports, the form and the download.

```php
public function options(Journal $journal, User $user): array { return DateRange::options(); }

public function rows(ReportRequest $request): Generator
{
    yield [__('common.id'), __('common.title')];

    foreach (DateRange::limit($request->journal->issues()->getQuery(), 'date_published', $request)->lazyById(200, 'issue_id') as $issue) {
        yield [$issue->id, $issue->identification()];
    }
}
```

- `yield` the lines: the file is sent while it is made. An exception before the first line is an error as usual, one later is
  logged and the last line of the file says that it is not complete.
- Dates, numbers and booleans can be given as they are. `App\Support\Csv` escapes, and text that a spreadsheet program would run
  as a formula gets an apostrophe in front.
- `permission()` is for the whole report. What the user may not know about one submission is left out in `rows()`: start from
  `EditorialSubmissions`, go through them with its `lazily()`, and ask `accessTo($submission)`.
- `$request->option('start_date')` has the type of its field, and its default if nothing was chosen.

| | |
|---|---|
| `GET statistics/reports` | those that the user may have: `name`, `title`, `description`, `options`, `values` (the defaults) and `url` |
| `GET statistics/reports/{name}?startDate=2026-01-01` | the file, with the options as parameters |

## Tests

A test of a plugin extends `Tests\TestCase` and switches it on with
`$this->enablePlugin('funding', $this->journal, ['remind_days_before' => 30])`. The tables of all plugins are there.
`tests/Feature/Plugins/ExamplePluginTest.php` shows how fields, the API, a block, a job and an email are tested. For what
asks a service, `Http::preventStrayRequests()` and `Http::fake()`.

The tests of a plugin are in its directory `tests` and need no configuration. They are not run with those of the application:

    DB_DATABASE=ojs_test sh tests/run.sh plugins/funding/tests

## Moving an old plugin

In this order there is something to see after each step:

1. `plugin.json` with the `settingsName` of the old plugin, and an empty provider. Copy `locale` to `lang`, one file for each
   language, and remove at the end what is not used any more.
2. `settings()`, with the names of the old settings in snake case: `googleAnalyticsSiteId` is `google_analytics_site_id`.
   Then a journal that had the plugin has it again, as it was.
3. Fields and tables. A field reads what is stored already if its name is the old one in snake case. A table that exists
   stays: its migration asks `Schema::hasTable()` first.
4. Go through the hooks in `register()` with the table below. What has no place here is missing in the platform: add an event,
   a contract or a slot, not a way around.
5. Scripts and tests.

| Old | New |
|---|---|
| `version.xml` | `plugin.json` |
| `register()` and `getEnabled()` | `boot()` |
| `Hook::add('Schema::get::publication', …)` | `addFields(Publication::class, …)` |
| `Hook::add('…::after' or "X happened")` | `listen()` |
| `Hook::add('LoadHandler', …)` | `routes/web.php` |
| `Hook::add('APIHandler::endpoints::…')` | `routes/api.php` |
| `Hook::add('Templates::…')` | `fill()`, or a block |
| `TemplateManager::display`, `addStyleSheet()`, `addJavaScript()`, `addHeader()` | `siteStyles`, `siteScripts`, `HeadComposing` |
| block plugin | `extend(SidebarBlock::class, …)`. `key()` is the old name of the plugin in lower case |
| theme plugin: `init()`, `addOption()`, `addMenuArea()`, `setParent()` | `boot()`, `options()`, `menuAreas()`, `"parent"` in `plugin.json` |
| `manage()`, settings form, Smarty template | `settings()` |
| `getInstallMigration()` | `database/migrations` |
| `$this->getSetting($contextId, 'name')` | `$this->setting('name')` |
| `getActions()` | not needed |
| `Hook::add('Form::config::before', …)` | `pkp.registry.extendForm()`; in the form of the publication as in the wizard |
| `Hook::add('Submission::validateSubmit', …)`, `'Publication::validatePublish'` | `listen()` to `CheckingSubmission`, `CheckingPublication` |
| `storeExtendFn('workflow', 'getMenuItems', …)` with `getPrimaryItems` for a tab | `pkp.registry.addPublicationTab()` |
| `Hook::add('Template::SubmissionWizard::Section', …)` and `…::Review` | `pkp.registry.addPublicationFields()` or `addWizardSection()` |
| `TemplateManager::display` to change the `steps` of the wizard | `extend(SubmissionStep::class, …)` |
| `Hook::add('Template::Settings::website', …)` | `settings()`, or `storeExtendFn` on `settingsPage_website` |
| `Hook::add('LoadHandler', …)` for a page of the editorial interface, `setState(['menu' => …])` | `pkp.registry.addPage()` with `menu` |
| `DAO`, `DataObject`, `DAORegistry` | a model |
| `schema.xml`, `updateSchema()` | `database/migrations` |
| grid handler, `LinkAction`, `AjaxModal`, a `Form` with a template | `routes/api.php` with `<PkpItemTable>` and `useSubmissionParts()` |
| `scheduledTasks.xml`, `ScheduledTask` | `repeat()` |
| `Mailable`, `emailTemplates.xml` | `addMail()` |
| `addRoleAssignment()`, `authorize()` | `->can(…)` on the route |
| `$request->getContext()` | the `Journal $journal` of the address, or `CurrentJournal` |
| `$templateMgr->addJavaScript(…, ['contexts' => 'backend'])` | `scripts` in `plugin.json`; `pkp.registry` and `pkp.modules` work as in 3.5 |
| `i18nExtractKeys.vite.js`, `uiLocaleKeysBackend.json` | not needed |
| `Vue` components without a prefix, `$.pkp`, `pkp.const`, `<PkpGridWrapper>` | gone; components start with `Pkp`, the API gives words |
| `useCurrentUser()` | `useSessionStore()` of `pkp.modules.useSession`: `user`, `can('manageIssues')`. What somebody may do with a submission is in `can` of `submission` and of `submission.stages` |
| `extends: PkpFieldBase` | `useField()` of `pkp.modules.useField` with `<PkpFieldFrame>` |
| `t` in a template | `const {t} = useLocalize()` in the component |
| `addFieldComponent()` of `useForm` | `addField()` |
| `connectWithPayload()`, `connectWithErrors()` of `useForm` | `<PkpForm v-bind="form" @set="set" @success>` does both |
| `pkp.eventBus.$emit('notify', …)` | `useNotify()` |
| `pkp.eventBus.$emit('open-tab', …)` | `v-model:active-tab` of `<PkpTabs>`, or the address |
| `isOJS()`, `isOMP()`, `isOPS()` of `useApp` | not needed |

Stored settings are kept: set `settingsName` to the old name in
`plugin_settings`, which is the class name of the old plugin in lower case.

## Where the old plugins are now

A new plugin with the `settingsName` of the old one is on or off as before, with its settings. `ojs:upgrade` names the plugins
that were on and that nothing replaces, also those from elsewhere (`App\Upgrade\OldPlugins`; what moves into the core has to be
added there).

| Old plugin | Now |
|---|---|
| `generic/announcementFeed` | `plugins/announcement-feed` |
| `generic/backendUiExample` | an example for developers: now `tests/fixtures/example-plugins/funding`, which is not part of an installation |
| `generic/citationStyleLanguage` | `plugins/citation-styles` |
| `generic/credit` | core: contributor roles (CRediT) of an author |
| `generic/crossref` | `plugins/crossref` |
| `generic/customBlockManager` | core: `App\Website\Blocks\CustomBlocks`, with the stored blocks |
| `generic/datacite` | `plugins/datacite` |
| `generic/doaj` | `plugins/doaj` |
| `generic/driver` | core: the set `driver` of OAI-PMH, `App\Oai\DriverSet`. It is always there |
| `generic/dublinCoreMeta`, `generic/googleScholar` | core: `ArticleHead`. Always there |
| `generic/funding` | core: funders of a submission. The example for developers has the same name and is something else |
| `generic/googleAnalytics` | `plugins/google-analytics` |
| `generic/grobidMetadataExtractor` | nothing. The command reports it |
| `generic/htmlArticleGalley` | core: `App\Website\HtmlGalley` |
| `generic/jatsTemplate` | core: `App\Jats`, used by `plugins/oai-jats` |
| `generic/lensGalley` | nothing: XML galleys are downloaded. The command reports it |
| `generic/orcidProfile` | core: ORCID |
| `generic/pdfJsViewer` | `plugins/pdf-viewer` |
| `generic/pflPlugin` | `plugins/publication-facts-label` |
| `generic/recommendByAuthor`, `generic/recommendBySimilarity` | `plugins/recommend-by-author`, `plugins/recommend-by-similarity`. Each journal switches them on; it was once for the site |
| `generic/staticPages` | core: custom pages of the menus. A migration moves the pages |
| `generic/tinymce` | core: the text fields of the editorial interface |
| `generic/usageEvent` | core: `ContentViewed` and `App\Usage` |
| `generic/webFeed` | `plugins/web-feed` |
| `blocks/browse`, `developedBy`, `information`, `languageToggle`, `makeSubmission`, `subscription` | core: `App\Website\Blocks\Sidebar`, chosen in the sidebar with the same keys |
| `metadata/dc11` | core: `App\Oai\Formats\DublinCore` and `ArticleHead` |
| `oaiMetadataFormats/dc`, `marc`, `marcxml` | core: `App\Oai\Formats` |
| `oaiMetadataFormats/oaiJats` | `plugins/oai-jats` |
| `reports/articles`, `reviewReport`, `subscriptions` | `plugins/articles-report`, `plugins/reviews-report`, `plugins/subscriptions-report` |
| `reports/counter` | core: `App\Reports\CounterReport`, and COUNTER_SUSHI for programs |
| `importexport/native`, `pubmed`, `users` | `plugins/native`, `plugins/pubmed`, `plugins/users-xml` |
| `paymethod/manual` | core: `App\Payments\ManualPayment` |
| `paymethod/paypal` | `plugins/paypal` |
| `pubIds/urn` | `plugins/urn` |
| `themes/eidos` | `plugins/eidos` |
| `themes/default`, `bootstrap3`, `defaultManuscript` | nothing. Journals that use them are shown with Eidos, and the command names them |
