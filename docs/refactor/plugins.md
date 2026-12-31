# Plugins

A plugin is a Laravel service provider with a `plugin.json`, in the directory `plugins/{name}` of an application, for example
`apps/ojs/plugins/doaj`. Those that come with more than one application are in `packages/plugins/{name}`, a package that
Composer installs. `plugin:install` puts those of others into `installed-plugins/{name}`. If several have the same name, that
in `installed-plugins` is taken, then that in `plugins`, so a server can have a newer one.

The platform is the same in OJS, OMP and OPS, and a plugin can be for one of them or for all. In the core a journal, press or server is a
**context** (`Pkp\Core\Models\Context`), its sections or series are a **section**, and an article, book or preprint is a **work**.
The examples say `ojs`; the commands of the others begin with `omp:` and `ops:`, the addresses of their API with `/api/v2/presses/` and
`/api/v2/servers/`.

- [A first plugin](#a-first-plugin), [settings](#settings), [data of its own](#data-of-its-own)
- [What can be extended](#what-can-be-extended), and the lists: [events](#events), [slots](#slots), [services](#services), [contracts](#contracts)
- [Scripts for the editorial interface](#scripts-for-the-editorial-interface)
- [A plugin for all applications](#a-plugin-for-all-applications), [tests](#tests), [handing it out](#handing-it-out)
- [Moving an old plugin](#moving-an-old-plugin) of version 3, and [where the old plugins are now](#where-the-old-plugins-are-now)

How to make a theme is in [themes.md](themes.md).

## A first plugin

It shows a line of thanks below every article, book or preprint, and managers write the line. Three files, in the directory of an
application. `plugins/thanks/plugin.json`:

```json
{
    "name": "thanks",
    "apps": ["ojs", "omp", "ops"],
    "title": "Thanks",
    "version": "1.0.0",
    "namespace": "Thanks\\",
    "provider": "ThanksPlugin"
}
```

`plugins/thanks/src/ThanksPlugin.php`:

```php
<?php

namespace Thanks;

use Pkp\Core\Fields\Field;
use Pkp\Core\Plugins\Plugin;
use Pkp\Core\Queries\WorkPage;

/** A line of thanks below every published work. */
final class ThanksPlugin extends Plugin
{
    public static function settings(): array
    {
        return [Field::string('line')->localized()->label('Line below each work')];
    }

    public function boot(): void
    {
        $this->fill('work.footer', view: 'thanks::line', data: $this->line(...));
    }

    /** @return array{line: string}|null null shows nothing */
    private function line(WorkPage $work): ?array
    {
        $line = $this->setting('line')->best();

        return blank($line) ? null : ['line' => $line];
    }
}
```

`plugins/thanks/resources/views/line.blade.php`:

```blade
<p class="thanks">{{ $line }}</p>
```

`php artisan plugin:list thanks` says whether something is wrong with it. Switch it on under Settings, Website, Plugins, write the line in its
settings, and look at a published work.

## A plugin with everything

`packages/plugins/tests/funding` uses each part of the platform once: grants of submissions, with a field of the
publication that authors are asked for, a step of the wizard, a table, an API, a permission, a tab, a page in the menu, a column and a filter in
the list of submissions, a part on the page of the work, the field in the search and in the JATS XML of articles, an email, a
notification, a daily job, a listener in the queue, a command and settings. It is tested in OJS, OMP and OPS, so it works
with the platform as it is now. To try it, from the root of the repository:

    cd apps/ojs
    cp -R ../../packages/plugins/tests/funding plugins/funding
    php artisan migrate
    (cd ../.. && npm run build:plugin apps/ojs/plugins/funding)

Then switch it on under Settings, Website, Plugins. For a plugin of your own, change the name, the namespace, the keys of
the messages, the table and the key of the email. How others get it is in [Handing it out](#handing-it-out).

    plugins/funding/
        plugin.json
        src/FundingPlugin.php        the provider
        routes/api.php               /api/v2/journals/{context}/plugins/funding/…, for users who are signed in
        routes/api-public.php        the same, for everybody who can visit the journal
        routes/web.php               /{context}/…
        resources/views              view('funding::…')
        lang/en/*.po
        lang-ojs/en/*.po             texts in the words of one application, see "A plugin for all applications"
        database/migrations
        tests/                       see "Tests"
        dist/                        built scripts and styles

In OMP and OPS the addresses begin with `/api/v2/presses` and `/api/v2/servers`. The parameter is `$context` in all three.

`plugin.json`, with all that it can have:

    {
        "name": "funding",
        "apps": ["ojs", "omp", "ops"],
        "title": "plugins.funding.title",
        "description": "plugins.funding.description",
        "version": "1.0.0",
        "namespace": "Funding\\",
        "provider": "FundingPlugin",
        "settingsName": "fundingplugin",
        "siteWide": false,
        "enabledByDefault": false,
        "scripts": ["dist/editorial.js"],
        "styles": [],
        "siteScripts": ["dist/site.js"],
        "siteStyles": ["dist/site.css"],
        "compatible": ["4.0"]
    }

Only `name`, `apps`, `title`, `version`, `namespace` and `provider` are needed. `apps` says for which applications the plugin
is, of `ojs`, `omp` and `ops`. In the others it leaves no trace: no classes, messages, migrations or entry in the list. A
`plugin.json` without it is not loaded, nor is one that is not valid JSON: the list of plugins names it, and
`php artisan plugin:list` says what is wrong. With a provider for each application:

    "apps": ["ojs", "omp"],
    "provider": {"ojs": "Ojs\\FundingPlugin", "omp": "Omp\\FundingPlugin"}

The title and the description are keys of
messages in `lang`. Without `settingsName` the settings are stored under the name without hyphens and with `plugin` at the
end, here `fundingplugin`.

`compatible` has the versions of the application that the author has tried, `4.0` for all that begin with it. A plugin that
does not name the present one is not installed. If the application is updated later, the plugin stays on, and the command for
the update names it. Without `compatible` nobody is told anything.

`scripts` and `styles` are for the editorial interface, `siteScripts` and `siteStyles` for the public pages. They are
sent from `/build/plugins/{name}/…`, only files with these types below `dist`. A theme has a `"parent"` too, see
[themes.md](themes.md).

The provider:

    final class FundingPlugin extends Plugin
    {
        public static function settings(): array
        {
            return [Field::boolean('role_required')->default(false)];
        }

        public function boot(): void
        {
            $this->addFields(Publication::class, Field::string('funder_role')->localized()->rules('max:2000'));
            $this->listen(PublicationPublished::class, ExpectReports::class);
            $this->fill('work.sidebar', view: 'funding::grants', data: $this->shownWith(...));
        }
    }

## Where it is switched on

Providers of all installed plugins are booted. Fields, listeners, contracts and
routes added with the methods of `Plugin` take effect only for the journals, presses or servers in which
the plugin is enabled. In a queued job that is the one the job belongs to.
So do not test "am I enabled" in `boot()`: there is no context yet. A command has none either, so it works for one
in `app(CurrentContext::class)->run($context, fn () => …)`, and so does a test that calls a class directly
(`Pkp\Core\Support\CurrentContext`).

Managers switch a plugin on in the settings of the website, a plugin with `siteWide` is switched on by administrators
of the site.

## Settings

The form is made from the fields of `settings()`:

    Field::string('greeting')->localized()->label('plugins.funding.greeting')->description('plugins.funding.greeting.description'),
    Field::string('mode')->options(['test' => 'plugins.funding.test', 'live' => 'plugins.funding.live'])->default('test'),
    Field::string('api_key')->encrypted()->hidden()->rules('required'),

`label()`, `description()`, `options()` and `heading()`, which stands above a box to tick, take keys of messages. Options are a select, and in a `list` checkboxes. A
`list` without options needs rules for its items, `Field::list('hosts', ['string'])`, and is written one value per line. A
`list` that is `ordered()` keeps the order in which its options are chosen, and one that is `open()` may hold values that are
not among the options, e.g. those of a plugin that is off. `multiline()` is a larger field, `color()` a colour,
`webAddress()` something that a page makes a link of, and `onlyIf('mode', 'live')` shows a field only with that value of another. A `hidden()` setting can be entered but is never shown again; with `readOnly()` too it is not in the form at all. What
does not fit into such a form is a component of the plugin in a settings tab. `checkSettings()` of the provider refuses
values that do not fit together, e.g. a key that is needed only while something is switched on. In `routes/api.php` the address
`settings` is taken.

The provider reads them with `$this->setting('mode')`, other classes with
`app(PluginManager::class)->settings('funding', $context)->get('mode')`. A plugin with `siteWide` gets those of the site
in every journal, press or server. They are cached: after changing the table
`plugin_settings` by hand, run `php artisan cache:clear`.

## Data of its own

One value that belongs to a submission, publication or something else of the core is a field, see `addFields()`. In PHP it
is `$publication->getAttribute('funder_role')`, in the API `funderRole`. `rules()` are for the value alone, because drafts
are saved while somebody writes. What is needed, maybe only together with another value, is said by listeners to
`CheckingSubmission`, `CheckingPublication` and `CheckingMetadata`, which share a method in the example.

The native XML takes the fields of articles or books, their versions, contributors, galleys or files, and issues along to another
journal or press that has the plugin too, and those of preprints to another server. A table of the plugin is not in it.

For more, make a table in `database/migrations`, with a foreign key that deletes the rows with what they belong to, and a
model that extends `Pkp\Core\Models\Model`:

    Submission::resolveRelationUsing('grants', Grant::of(...));

With this relation an address finds only the grants of its submission, and `->can()` asks the policy of the submission:

    Route::patch('submissions/{submission}/grants/{grant}', 'update')
        ->can('updateFunders', 'submission')->whereNumber('grant')->name('submissions.grants.update');

Requests extend `ApiRequest`, or `ListRequest` for a list in pages, and answers are a `Resource`. A list over many
submissions starts from `EditorialSubmissions`, or it shows what its reader may not see.

## Actions, history and notifications

An action is a class like those in `packages/core/src/Actions`, and its route has `->can('confirmGrants', 'submission')`, see
[permissions.md](permissions.md#extending-it). In its transaction it can write into the history of the submission, with a
message of the plugin and values for that:

    $log->record($submission, SubmissionLogEvent::PluginEvent, $actor,
        ['data' => ['funder' => $grant->funder]], 'plugins.funding.log.grantConfirmed');

Everybody who may open the history can read this: never write there who reviews.

Notifications are the cases of an enum that implements `NotificationKind`, made known with `addNotifications()`. Users find
those with a `category()` among their preferences, in journals that use the plugin. The numbers are stored, so they never
change and have to be your own: take a large one. In the API the name is `funding:grantConfirmed`.

    $notifier->send(FundingNotification::ReportDue, $context, AssignedAuthors::of($submission), $submission,
        mail: fn (User $author) => new GrantReportDue($submission, $grant));

## Emails

A subclass of `Pkp\Core\Mail\TemplateMail`, or of one that has values already, such as `SubmissionMail`, made known with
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
| store more about a submission, publication, contributor, user, context … | `addFields()`. Stored, validated, copied to new versions, in the API and its documentation |
| do something when something happens | `listen()` to an event of `packages/core/src/Events` and `app/Events`, with a closure or a class that has `handle()`. The class can implement `ShouldQueue`, `ShouldQueueAfterCommit` or `ShouldHandleEventsAfterCommit`, as in Laravel |
| change data on its way, or add a check | events whose object can be changed; see "Events" |
| add endpoints | `routes/api.php` with policies as in core, `->can(…)` on every route; `routes/api-public.php` for guests |
| add public pages | `routes/web.php` |
| settings of the plugin | `settings()`. The API and the form follow from it |
| offer a viewer of files, payment method, report, export, DOI agency, block … | `extend()` one of the [contracts](#contracts) in `packages/core/src/Extensions/Contracts` and `app/Extensions/Contracts` |
| send an email with a template | a subclass of `Pkp\Core\Mail\TemplateMail`, made known with `addMail()`, see [Emails](#emails) |
| add values to emails, or stop one | `listen()` to `MailComposing`, or to `MessageSending` of Laravel with `TemplateMail::behind($event)` |
| add a block to the home page, a work or the sidebar | `extend()` with `HomepageBlock`, `WorkBlock`, `SidebarBlock`; managers choose it in the options of the theme or the sidebar |
| show something at another place of a public page | `$this->fill('work.main', view: 'crossref::cited-by', data: fn (…) => …)`, see "Slots" |
| add tags to the head of public pages, or change colours and fonts | `listen()` to `HeadComposing` |
| an interactive part of a public page | `siteScripts` with `pkp.islands.add()`, see [public-site.md](public-site.md) |
| change how public pages look | a theme: a plugin whose provider extends `Pkp\Core\Website\Theme`, see [themes.md](themes.md) |
| permissions | an enum, `grant()` and `Gate::define()`, see [permissions.md](permissions.md#extending-it) |
| tell users, as they want to be told | `addNotifications()` and `Notifier`, see [above](#actions-history-and-notifications) |
| write into the history of a submission | `ActivityLog` with `SubmissionLogEvent::PluginEvent` |
| filter the lists of submissions | `extend()` with `SubmissionFilter` |
| ask authors for something before they submit | `addPublicationFields()` or `addWizardSection()` of `pkp.registry`; for a step of its own `extend()` with `SubmissionStep`, see [below](#steps-of-the-wizard) |
| decide in OPS which authors post without a moderator | `extend()` with `App\Extensions\Contracts\ScreeningRule` |
| offer terms of a classification for keywords, subjects … | `extend()` with `TermSource` |
| find works by more texts | `listen()` to `SearchComposing` |
| commands | `$this->commands([ListReports::class])`, as in Laravel |
| recurring work | `repeat('name', 'daily', fn (Context $context) => …)` in the provider: once for each context that uses the plugin. `schedule()` for what belongs to the site |
| the editorial interface: pages, menu, columns, actions, tabs, forms | `scripts` with `pkp.registry`, see [below](#scripts-for-the-editorial-interface) |

## Events

Those of `packages/core/src/Events`, in all three applications, for `listen()`:

| Event | |
|---|---|
| `SubmissionFileAdded`, `SubmissionFileRevised`, `SubmissionFileUpdated`, `SubmissionFileDeleted` | `$file`, `$actor` |
| `SubmissionStarted` | `$submission`, `$actor`. A draft with its first version |
| `SubmissionSubmitted` | `$submission`, `$actor`. It has its editors already |
| `SubmissionStageChanged` | `$submission`, `$from`, `$actor` |
| `SubmissionFileChanging` | `$file`, `$isDeleted`. It is about to be replaced or deleted: the moment to look after what refers to it. Without a queue |
| `SubmissionDeleted`, `PublicationDeleted` | the model with its last values, `$actor`. It cannot be loaded again: a queued listener takes the values it needs |
| `PublicationDeleting` | `$publication`, `$actor`. In the same transaction, for what no foreign key deletes. A `StateConflict` keeps the version |
| `ErasingSubmissions` | `$submissions`, a query. Many are deleted at once, without a `SubmissionDeleted` for each. Without a queue, for what no foreign key deletes |
| `ParticipantAssigned` | `$assignment`, `$actor` |
| `DecisionRecorded` | `$decision`, also a recommendation, which is not for authors, and `$requestFee`: whether the editor asks for the fee that is due or waives it. Before the commit, so what a listener refuses is not decided |
| `PublicationPublished`, `PublicationScheduled`, `PublicationUnpublished` | `$publication`, `$actor`. The status of the submission is up to date. After `PublicationUnpublished` also `$previousStatus` and `$wasCurrent` |
| `PublicationVersionCreated`, `PublicationChanged` | `$publication`, `$actor`. A changed version can be online. `$publication->wasChanged('funder_role')`, without a queue |
| `CheckingSubmission`, `CheckingPublication` | `$problems->add('keywords', '…')` keeps a draft from being submitted or a version from being published. `$warnings` of a version only warn |
| `CheckingMetadata` | the same for a change of the metadata of what was submitted. `$publication` is as it would be. Problems that were there before do not count, unless the property is in the request |
| `SearchComposing` | `$event->add($text)` puts a text, or one for each language, into the search index of the `$work`. If it is not a field of the version, `UpdateSearchIndex::dispatch($submissionId)` after a change |
| `ReviewRoundOpened` | `$round`, `$actor` |
| `ReviewerAssigned`, `ReviewRequestAnswered`, `ReviewSubmitted`, `ReviewAssignmentChanged`, `ReviewerWithdrawn` | `$review`, `$actor`. After `ReviewerWithdrawn` the review may be deleted. They tell who reviews: never pass them on to authors |
| `SubmissionImported` | `$submission`, `$actor`. All of its versions are there, `PublicationPublished` does not come for them |
| `PaymentReceived` | `$payment` |
| `NotingContextIdentity` | `$published`, an issue or a version that gets the names of the `$context` of this day and is saved afterwards |
| `ListingCitationStyles` | `$styles`, those that the editor of the text of a work offers in `$context` |
| `OrcidDepositRequested` | `$work`, a contributor or a review that is to be added to the ORCID record of somebody |
| `AnnouncementSent` | `$announcement`, `$actor`: readers are told |
| `CommentPosted`, `CommentReported` | `$comment`, `$report` |
| `UserRegistered`, `AccountCreated` | `$user`, `$context`, which is null for somebody who registers at the site, and with `AccountCreated` also `$creator` |
| `RolesEnded`, `MastheadVisibilityChanged` | the groups or the membership |
| `UsersMerged` | `$merged`, `$into`. `$merged` is about to be deleted. Listen without a queue and move what the plugin keeps about users |
| `ContextCreated`, `ContextAvailabilityChanged` | `$context` |
| `ContextDeleting` | `$context`. The last moment to read from it or to delete what has no foreign key to it. Not for `listen()` if the plugin is off there but still has data: use `Event::listen()` |
| `PluginSettingsChanged` | `$plugin`, `$context`: a manager switched it on or saved its settings, e.g. to check a new account in the queue. The answer to the manager can be a setting that is `readOnly()`, see `apps/ojs/plugins/publication-facts-label` |
| `HeadComposing` | `$head->meta('citation_…', …)`, `link()`, `cssVariable()`; `$context`, and `$page`, the name of the route |
| `MailComposing` | `$mail`, and `$values->set('name', '…')` for the placeholders |
| `InvitationSent`, `PasswordResetRequested` | carry a link that opens an account. A queued listener implements `ShouldBeEncrypted`; never log or store them |

Those of one application, in its `app/Events`:

| | |
|---|---|
| All three | `ContentViewed`, for whatever sends a page or a file: `event(ContentViewed::galley($journal, $publication, $galley, $file))`. Each application has its own, with `App\Events\ContentViewed::series()`, `chapter()` and `file()` in OMP |
| OJS | `IssueCreated`, `IssuePublished`, `IssueUnpublished`, `IssueDeleted`: `$issue`, `$actor`. `IssueChanged`: `$issue`. `IssueImported`: `$issue`, `$actor`, instead of `IssueCreated` |
| OJS | `JatsComposing`: `$document`, a `DOMDocument` that can be changed, and `$article`. The JATS XML made from the metadata, not a file that somebody uploaded |

## Scripts for the editorial interface

`resources/js/editorial.js` of the plugin changes the interface while it starts:

    import FundingReport from './FundingReport.vue';
    import FundingCell from './FundingCell.vue';

    const {registry, modules} = pkp;

    registry.registerComponent('FundingCell', FundingCell);

    // A page at /{path of the journal}/plugins/funding/report, with an entry in the menu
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
        // If authors shall read something else than the value before they submit; null for nothing
        review: {funderRole: ({publication}) => ({html: '…'})},
    });

    // Or a component that saves by itself, in a step that the plugin has added
    registry.addWizardSection({
        step: 'funding:grants',
        name: 'grants',
        label: 'plugins.funding.grants',
        description: 'plugins.funding.grants.description', // if it needs one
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

`npm run build:plugin apps/ojs/plugins/funding`, in the root of the repository, builds it to `dist/editorial.js` and, if there are styles, `dist/editorial.css`,
which `plugin.json` names under `scripts` and `styles`. With `-- --watch` it builds again after each change. The plugin
needs no `package.json` and no configuration.

- **`pkp.registry`** has `registerComponent`, `registerDirective`, `addPage`, `extendForm`, `addPublicationFields`, `addWizardSection`, `addPublicationTab`, `addSubmissionColumn`, `storeExtendFn` (change the result of a
  function), `storeExtend` (add state of its own), `storeAddFn` and `getPiniaStore`.
- **`pkp.modules`** has Vue, Pinia, the router and the composables, e.g. `pkp.modules.useFetch.useFetch`. The components
  of the library are known in templates with the prefix `Pkp`: `<PkpButton>`, `<PkpTable>`. Both lists are in
  `packages/core/resources/js/editorial/plugins/modules.js`. `import {ref} from 'vue'` gives the Vue of the application.
- **`extendForm(id, (form, context) => …)`** can add fields, groups and pages, also after waiting for a request. The names
  of the fields are those of the API. The context has what the form is about, e.g. `submission` and `publication`. The ids
  are in the names of the stores, without `builtForm_` or `settingsForm_`: `publicationMetadata`, `wizardDetails`,
  `contributor`, `galley`, `category`, `section`, `reviewSetup`. Values for the new fields of a form of settings are
  what the function returns.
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

The steps come from the server, what is in them from the browser. Those of the core are in `Pkp\Core\Enums\WizardStep`: `files`,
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

Places on the public pages, for `fill()`. The closure for the data gets what the slot gives as named arguments, and returns the
variables of the view, or null to show nothing. It loads what the view shows. Without a closure the view gets what the
slot gives.

| Slot | Gives | Where |
|---|---|---|
| `work.summary` | `publication` | below a work in the lists of OJS and OPS |
| `work.actions` | `work` (a `WorkPage`) | below the buttons to download a work |
| `work.sidebar` | `work` | after the blocks at the side |
| `work.main` | `work` | after the summary, before the references |
| `work.reference` | `citation` | after each reference |
| `work.footer` | `work` | below the work, e.g. other articles. In OJS `<x-article.recommended>` shows a list |
| `issue.header` | `issue` | below the description of an issue. Only OJS |
| `chapter.actions` | `chapter` | below the files on the page of a chapter. Only OMP |
| `home.before` | | above the rest of the home page |
| `search.form` | `form` (a `SearchForm`) | at the end of the filters of the search |
| `search.results.before` | `form`, `results` | above the results of a search |
| `login.before`, `login.after`, `register.before`, `register.after` | | around the form |
| `site.footer` | | at the end of all pages |
| `viewer.footer` | | at the end of a page that a full text fills. Only what lies over the page has room there |

Something beside the work goes into the slot `work.sidebar`, which every theme shows. A `WorkBlock` is for a theme that lets
managers choose among the blocks, as Eidos does. The default theme has no such choice and shows only its own.

A slot in a list is called once for each entry: there the data must not query.

If the data or the view of a slot or a block throws, or a listener to `HeadComposing`, that part is left out, the error is in
the log, and readers get the rest of the page. The same happens to a class for `extend()` that cannot be made, apart from a
`ScreeningRule` of OPS: without it nobody can say that an author may post. In tests the error is thrown.

Each application says which slots it has. `fill()` with another one throws, and so do `listen()` with a
class that is not there and `extend()` with a contract that the class does not implement.

## Services

From the container:

| Service | For |
|---|---|
| `EditorialSubmissions` | the submissions that a user works on: `of()` in one of their lists, `withKnownAuthors()` without those they review anonymously, `lazily()` one after the other for something long |
| `SubmissionFinder::matching()` | the search in submissions, without telling reviewers who wrote what |
| `Notifier::send()`, `clear()` | telling users in the application and by email, as far as they want to know |
| `ActivityLog::record()` | the history of a submission |
| `Uploads::find()`, `Uploads::fromDisk()`, `PublicFiles::add()`, `Download::send()` | taking over an upload or a file that the plugin made, storing an image for everybody, sending a private file |
| `SendInvitation` | links with a key |
| `Pkp\Core\Xml\XmlBuilder`, `Markup`, `XmlDocument` | writing XML, also a file of any length (`XmlBuilder::toFile()`), titles with their markup, reading what a service answers, and checking against an XSD or DTD of the plugin. Nothing is loaded from the internet |
| `Languages::toBibliographic()`, `toBcp47()` | codes of languages for others |
| `PublicIdentifiers::of()` | the URN and similar numbers of a work, galley, file or issue. `IdentifiedKinds` lists what an application has |
| `$user->accessIn($context)`, `accessTo($submission)`, `fileRulesFor($submission)` | what somebody may do. Use them in policies |

A file of a submission leaves the server under `fileRulesFor()->nameFor($file)`: its own name can tell who wrote or
reviewed.

## Contracts

For `extend()`, in `packages/core/src/Extensions/Contracts`:

| Contract | |
|---|---|
| `PaymentMethod` | `begin()` says where the payer goes or what they do. It is asked for on each view of the page if the method is not online, so there it changes nothing. When the money is there: `FulfillPayment::handle($id, $this)`, as often as the provider calls, then lead the payer to `route('payment.show', [$context, $id])`. If the provider holds the money back: `AnnouncePayment::tellContext()`. If it fails: throw `PaymentFailed`. Example: `packages/plugins/paypal` |
| `DoiRegistrationAgency` | says for which types it registers, why it cannot (e.g. no account), what its XML of some DOIs is, and `deposit()`s one of them at a time in the queue. The types are the names of `IdentifiedKind`. The receipt says registered or waiting. `DepositRefused` is final, its message is for managers; any other exception is tried again. The page of the DOIs gets title, errors and actions from the core |
| `ChecksDeposits` | for an agency that answers later: `check()` is asked again and again until there is an answer |
| `PublicIdentifier` | another number of works, galleys, files and issues than the DOI, e.g. a URN: how it is made, checked and resolved. Its values are in a field of the plugin with the same name. Uniqueness, the API `identifiers`, showing it to readers and the native XML are done by the core. Example: `packages/plugins/urn` |
| `HomepageBlock`, `WorkBlock`, `SidebarBlock` | each is a `Block`: `key()`, `title()`, `view()`, and `data()`, which is called only where the block is chosen |
| `FileViewer` | shows full texts of a type of file in the page. The view gets the address of the file |
| `SubmissionStep` | one more step for authors before they submit, see [Steps of the wizard](#steps-of-the-wizard) |
| `SubmissionFilter` | a filter in the lists of submissions of editors and authors: `options()` to choose from, none if it is not for this user, and `apply()` to the query. Reviewers never have it, because it could tell them who wrote what |
| `SearchEngine` | another place for the search index, chosen with `SEARCH_ENGINE` |
| `TextExtractor` | gets the text out of a type of file for the search |
| `ImportExportTool` | brings content in or takes it out as a file, see "Tools for import and export" |
| `TermSource` | a classification to choose terms from, such as Thema for the subjects of books. `isUsed()` says for which journal and which of its lists, `isExclusive()` whether nothing else is offered. `keeps(Term $term)` has to be there too: whether a term that other works have can be offered, `false` for one of this classification that it has no longer. `return true;` if you have no such case. Example: `App\Onix\ThemaSubjects` of OMP |
| `NotificationOwner` | something that notifications can be about, beside submissions: its model, and the page that they lead to |
| `ScreeningRule` | only OPS, `App\Extensions\Contracts`: why an author cannot post without a moderator, on servers that let authors post |
| `Report` | a table about the journal as a CSV file, see "Reports" |
| `OaiFormat` | a metadata format for harvesters. `WorkMetadata` has the parts in all languages |

`MenuItemType` is something that a menu of the website can link to. It says when readers see it (`condition()`, for the managers) and whether
menus of the site can have it, too (`isForSite()`). `HasChoices` is for a type that leads to one of several things, such as a series. Examples are in
`app/Website/MenuItems` of each application.

An endpoint of a plugin that gives lasting access to something takes the middleware `OwnerIsPresent` and
`ConfirmedPassword`, as API tokens do. Ids in its addresses need `whereNumber()`, unless the parameter is in
`RouteServiceProvider::IDS`.

Plugins that come with the applications, as examples: `citation-styles` (settings, a slot, pages and a script),
`pdf-viewer` (a contract), `recommend-by-author` and `recommend-by-similarity` (a slot with a query),
`native` and `users-xml` (tools for import and export), `crossref` and `datacite` (registration of DOIs), `doaj` (a service
with a queue, a list of its own in the editorial interface, an export), `pubmed` (an export), `articles-report`, `reviews-report` and `subscriptions-report` (reports),
`google-analytics` (a service for the pages of readers, with consent), `publication-facts-label` (settings of 3.6, a daily job that
asks other services and tells the manager in the settings what it found), `urn` (public identifiers, one
more part on the page of a submission); in OMP `monograph-report`, `onix` (an export that says what is missing) and `books-csv` (an import). `dist` of a plugin can be
written by hand, as in `citation-styles`: a small script needs no build.

## Tools for import and export

A tool implements `ImportExportTool` and has one or more operations, each an `Import` or an `Export`. From that follow its
page under Tools, its place in the API and its commands. The tool says what a user needs besides the permission to import and
export. An operation says which options there are (`Field`s, as for settings), and with `notice()` which settings are missing, above
its form. That is HTML with a link to them:

```php
public function notice(Context $context): ?string
{
    return blank($context->publisher_institution)
        ? __('plugins.importexport.example.publisherMissing', ['url' => url("$context->path/management/settings/context")])
        : null;
}
```

What can be chosen for an export is a `Selection`. `CommonSelection` of the core has the submissions, the published works and the
users, in OJS `App\ImportExport\IssueSelection` the issues. A plugin that exports something else has an enum of its own that
implements `Selection`, and a class that implements `Choices` for the list to choose from.

```php
final class IssueList extends Export
{
    public function name(): string { return 'issues'; }
    public function title(): string { return __('plugins.importexport.example.issues'); }
    public function extension(): string { return 'csv'; }
    public function selects(): Selection { return IssueSelection::Issues; }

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
- Read and write streams: `Pkp\Core\ImportExport\Xml\RecordReader` gives the records of an XML file one by one, with large contents in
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
| `php artisan ojs:tools {path of the journal}` | what there is |
| `php artisan ojs:import {tool} {path of the journal} {file} [--user=] [--option=name=value]` | at once, without the queue |
| `php artisan ojs:export {tool} {path of the journal} {file} [operation] [ids…]` | the same |

## Reports

A report implements `Report`: a name, title and description, who may have it, options (`Field`s, as for settings) and the
lines. From that follow its place on the page of the reports, the form and the download.

```php
public function options(Context $context, User $user): array { return DateRange::options(); }

public function rows(ReportRequest $request): Generator
{
    yield [__('common.id'), __('common.title')];

    foreach (DateRange::limit($request->context->issues()->getQuery(), 'date_published', $request)->lazyById(200, 'issue_id') as $issue) {
        yield [$issue->id, $issue->identification()];
    }
}
```

- `yield` the lines: the file is sent while it is made. An exception before the first line is an error as usual, one later is
  logged and the last line of the file says that it is not complete.
- Dates, numbers and booleans can be given as they are. `Pkp\Core\Support\Csv` escapes, and text that a spreadsheet program would run
  as a formula gets an apostrophe in front.
- `permission()` is for the whole report. What the user may not know about one submission is left out in `rows()`: start from
  `EditorialSubmissions`, go through them with its `lazily()`, and ask `accessTo($submission)`.
- `$request->option('start_date')` has the type of its field, and its default if nothing was chosen.

| | |
|---|---|
| `GET statistics/reports` | those that the user may have: `name`, `title`, `description`, `options`, `values` (the defaults) and `url` |
| `GET statistics/reports/{name}?startDate=2026-01-01` | the file, with the options as parameters |

## A plugin for all applications

A plugin that names only classes of `Pkp\Core` and has all three in `apps` runs everywhere without a change. Examples are
`packages/plugins/announcement-feed` and `google-analytics`, and a small one in `packages/plugins/tests/reading-time`.
A migration gets the table of the contexts and its key from `ApplicationDefinition::current()->context()`.
What it uses of `App` ties it to one application: that goes to `src/Ojs`, `src/Omp` or `src/Ops`, with a provider for each.
`BorderTest` fails for `App\` anywhere else in `packages/plugins`. Two that differ are `packages/plugins/urn`, where each
application lists what can have a URN, and `crossref`, where it writes its own records. In `funding` only OJS has a provider
of its own, for the JATS XML.
An article, book or preprint on the public site is a `WorkPage`. Texts say "work". Where that would be odd, those of `lang-ojs`, `lang-omp` or `lang-ops` are used, which
come before those in `lang`. A text that only one application needs is there as well. Messages of the application that it
uses have to exist in each of them: better bring your own.

## Tests

A test of a plugin extends `Pkp\Core\Testing\TestCase`, and with the trait `HasPublishedWork` it needs nothing that differs
between articles, books and preprints:

    final class ReadingTimeTest extends TestCase
    {
        use HasPublishedWork;

        public function test_readers_see_it(): void
        {
            $this->enablePlugin('reading-time', $this->context, ['is_shown' => true]);
            $this->publication()->update(['reading_time' => '12 minutes']);
            $this->publish();

            $this->pageOfWork()->assertOk()->assertSee('12 minutes');
        }
    }

There are also `$this->submission`, `$this->manager`, `userWithRole()`, `asGuest()`, and `apiOf($this->context, 'submissions')` for
addresses of the API. The tables of all plugins are there. A plugin for one application can extend its `Tests\TestCase` as
well. `packages/plugins/tests/funding/tests` shows how fields, the API, the page of a work, a job and an email are tested. For
what asks a service, `Http::preventStrayRequests()` and `Http::fake()`.

The tests of a plugin are in its directory `tests` and need no configuration. Those in `packages/plugins` run with the tests of
every application, those in `plugins` only when asked for:

    DB_DATABASE=ojs_test sh tests/run.sh plugins/funding/tests

## Handing it out

One `.tar.gz` for all applications in `apps`, with the directory of the plugin and its built scripts. In the directory
`plugins`:

    (cd ../../.. && npm run build:plugin apps/ojs/plugins/funding)
    tar -czf funding-1.0.0.tar.gz --exclude=node_modules --exclude=tests funding
    shasum -a 256 funding-1.0.0.tar.gz            # give this along with the address

What the plugin needs from Composer is in its own `vendor`. Links, more than 200 MB, names that are equal except for capital
letters and names with other letters than those of ASCII are refused.

Whoever runs the server installs it, there is no installation in the browser:

    php artisan plugin:install funding-1.0.0.tar.gz
    php artisan plugin:install https://example.org/funding-1.0.0.tar.gz --sha256=…
    php artisan plugin:list
    php artisan plugin:remove funding

`plugin:install` puts it into `installed-plugins`, starts it once, runs its migrations, clears the caches and tells the workers of the queue.
A plugin of the same name is replaced, and comes back if the new one does not start or a migration fails. What a migration has
done by then stays, so a migration should not leave the old version without what it needs. `plugin:remove` takes away only
what is in that directory, not what came with the application. It leaves settings and tables, so a plugin can come back. Jobs of a removed plugin that are still in the queue fail, and can be repeated when it is
back. With the web server under another user, run these commands as the user who updates the
application.

If one of the commands is killed, a directory such as `.new-…` can stay in `installed-plugins`, or `.funding-before-…` with the version
before. Nothing looks into them. A plugin that was put there by hand and stops PHP itself, so that no page and no command
works, goes away with its directory.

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
| theme plugin | [themes.md](themes.md#porting-a-theme-of-version-3) |
| `manage()`, settings form with its template | `settings()` |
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
| `$request->getContext()` | the `Context $context` of the address, or `CurrentContext` |
| `$templateMgr->addJavaScript(…, ['contexts' => 'backend'])` | `scripts` in `plugin.json`; `pkp.registry` and `pkp.modules` work as in 3.5 |
| `i18nExtractKeys.vite.js`, `uiLocaleKeysBackend.json` | not needed |
| `Vue` components without a prefix, `$.pkp`, `pkp.const`, `<PkpGridWrapper>` | gone; components start with `Pkp`, the API gives words |
| `useCurrentUser()` | `useSessionStore()` of `pkp.modules.useSession`: `user`, `can('manageIssues')`. What somebody may do with a submission is in `can` of `submission` and of `submission.stages`. The stages that the application has are `me.site.stages` |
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
that were on and that nothing replaces, also those from elsewhere (`Pkp\Core\Upgrade\OldPlugins`; what takes the place of one
is in `database/data/old_plugins.php`, and what moves into the application has to be added there).

In OMP and OPS as in OJS, if the plugin was there:

| Old plugin | Now |
|---|---|
| `generic/announcementFeed` | `packages/plugins/announcement-feed` |
| `generic/backendUiExample` | an example for developers: now `packages/plugins/tests/funding`, which is not part of an installation |
| `generic/citationStyleLanguage` | `packages/plugins/citation-styles` |
| `generic/credit` | core: contributor roles (CRediT) of an author |
| `generic/crossref` | `packages/plugins/crossref`, in OJS and OPS |
| `generic/customBlockManager` | core: `Pkp\Core\Website\Blocks\CustomBlocks`, with the stored blocks |
| `generic/dublinCoreMeta`, `generic/googleScholar` | core: `WorkHead`, and `ArticleHead`, `BookHead` and `PreprintHead` for what only one kind of work has. Always there |
| `generic/funding` | core: funders of a submission. The example for developers has the same name and is something else |
| `generic/googleAnalytics` | `packages/plugins/google-analytics` |
| `generic/htmlArticleGalley`, `generic/htmlMonographFile` | core: `HtmlText`, `HtmlViewer` |
| `generic/orcidProfile` | core: ORCID |
| `generic/pdfJsViewer` | `packages/plugins/pdf-viewer` |
| `generic/staticPages` | core: custom pages of the menus. A migration moves the pages |
| `generic/tinymce` | core: the text fields of the editorial interface |
| `generic/usageEvent` | core: `ContentViewed` of the application, `UsageTables` and `Pkp\Core\Usage` |
| `generic/webFeed` | `packages/plugins/web-feed` |
| `blocks/browse`, `developedBy`, `information`, `languageToggle`, `makeSubmission`, `subscription` | `App\Website\Blocks\Sidebar` and that of the core, chosen in the sidebar with the same keys. One whose plugin was off is taken off the list by a migration |
| `metadata/dc11` | `App\Oai\Formats\DublinCore` and `WorkHead` |
| `oaiMetadataFormats/dc` | `App\Oai\Formats` |
| `importexport/native` | `packages/plugins/native` |
| `importexport/users` | `packages/plugins/users-xml`, in OJS and OMP |
| `paymethod/manual` · `paypal` | core: `Pkp\Core\Payments\ManualPayment` · `packages/plugins/paypal`. OPS has no payments |
| `pubIds/urn` | `packages/plugins/urn`, in OJS and OMP |
| `reports/reviewReport` | `packages/plugins/reviews-report`, in OJS and OMP |
| `themes/default` | `packages/default-theme`, with its options |
| other themes | nothing. Whoever used one has the default theme, and the command names them. How to keep it: [themes.md](themes.md#porting-a-theme-of-version-3) |

Only OJS:

| Old plugin | Now |
|---|---|
| `generic/datacite` | `apps/ojs/plugins/datacite` |
| `generic/doaj` | `apps/ojs/plugins/doaj` |
| `generic/driver` | the set `driver` of OAI-PMH, `App\Oai\DriverSet`. It is always there |
| `generic/grobidMetadataExtractor` | nothing. The command reports it |
| `generic/jatsTemplate` | `App\Jats`, used by `apps/ojs/plugins/oai-jats` |
| `generic/pflPlugin` | `apps/ojs/plugins/publication-facts-label` |
| `generic/recommendByAuthor`, `generic/recommendBySimilarity` | `apps/ojs/plugins/recommend-by-author`, `apps/ojs/plugins/recommend-by-similarity`. Each journal switches them on; it was once for the site |
| `oaiMetadataFormats/marc`, `marcxml` | `App\Oai\Formats` |
| `oaiMetadataFormats/oaiJats` | `apps/ojs/plugins/oai-jats` |
| `reports/articles` · `subscriptions` | `apps/ojs/plugins/articles-report` · `apps/ojs/plugins/subscriptions-report` |
| `reports/counter` | core: `Pkp\Core\Reports\CounterReport`, and COUNTER_SUSHI for programs |
| `importexport/pubmed` | `apps/ojs/plugins/pubmed` |
| `themes/eidos` | `packages/eidos` |

Only OMP:

| Old plugin | Now |
|---|---|
| `importexport/csv` | `apps/omp/plugins/books-csv` |
| `importexport/onix30` | `apps/omp/plugins/onix` |
| `reports/monographReport` | `apps/omp/plugins/monograph-report` |
