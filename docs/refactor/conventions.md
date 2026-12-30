# Conventions

The categories are the example to copy: `Category`, `CategoryPolicy`,
`SaveCategoryRequest`, `CategoryResource`, `CategoryController`, `CategoryApiTest`.

## In general

- Laravel's way first. No own layer over something the framework does.
- `final` classes, typed properties and return types, constructor promotion,
  enums instead of numbers and strings.
- Names a new colleague understands: `contributors`, not `authors` for a table
  that also holds organisations. Table and column names stay.
- A comment says *why*, or what a reader cannot see. It never mentions the old
  code, this refactoring or a ticket.
- No dead code, no options that nobody uses, no `// TODO`.
- Something is awkward to do? Improve the platform (`src/Fields`, `src/Access`,
  `src/Http/Resources/Resource.php` … of `packages/core`) instead of working around it.
- `composer lint` formats, also the packages. `composer analyse` must pass.
  It knows fields and relations, so relations need `@return HasMany<Issue, $this>`.
  Do not silence an error; correct its cause.

## Models

- In `app/Models`, extending `Pkp\Core\Models\Model`. Key and table names follow the
  database. `$model->id` always works.
- `casts()` for columns, `fields()` for the settings table. Dates are
  `datetime`, flags `boolean`, numbers with a meaning an enum.
- The names of foreign keys stay (`context_id`), the relation has a proper name
  (`journal()`).
- Behaviour that needs only the model itself is a method of the model.
- Local scopes for conditions that are asked in several places. A definition
  such as "active role" exists once.
- Every model has a factory whose default state is valid.

### A new field

Most need no column: one line in `fields()` of the model stores it in the settings table, validates it, and puts it into the
API and its description. An editorial note of an issue, for editors only:

    Field::string('editorial_note')->rules('max:5000')->visibleTo('update')

`visibleTo()` is an ability of the policy. The form is `issueForm.js`: `addFieldTextArea('editorialNote', {…})`, with its
texts in `lang/en`, of the core or of the application. A resource or a request that names its fields one by one needs it there as well, and the native XML has
its own list in `packages/plugins/native`.

A column is for what is sorted or searched by: a new migration with a date after the last one, `casts()`, a rule in
the request and a line in the resource. One of the core is also named in `packages/core/tests/names.php`.

If readers see it, it is in the views of each theme, `packages/default-theme` and for OJS `packages/eidos`.

An address that somebody types in and a page makes a link of is a `Field::string('…')->webAddress()`, a column gets the cast
`WebAddress`. `ChecksHostileValues` writes a script into all texts and looks at every page of the application.

## Actions

    final readonly class PublishPublication
    {
        public function __construct(private ...) {}

        public function handle(Publication $publication, ?User $actor): void
    }

- Journal and actor are arguments. An action never asks for the request or the
  signed-in user; the system itself is `null`.
- Requests at the same time: `Model::lockRow($id)` first in the transaction, then
  look at the state.
- Check the state first and throw `StateConflict('already_published', __('…'))`.
- Write in one transaction. Dispatch the event inside it (`IssuePublished::dispatch($issue)`); listeners are queued
  or implement `ShouldHandleEventsAfterCommit`.
- Simple CRUD needs no action: the controller saves the model.

## API

- URL: `/api/v2/journals/{journal}/submissions/{submission}/files/{file}`.
  Plural nouns, camelCase, at most as deep as ownership goes. What is not CRUD
  is a sub-resource: `POST …/publications/7/publish`, `POST …/decisions`.
  Things of the signed-in user are under `me`, things of the site under `site`.
  Names of routes are written like the address: `api.journals.userGroups.index`.
- An id in an address gets its parameter name into `RouteServiceProvider::IDS`.
  Anything but a number is then 404 and never reaches the database.
- Verbs: `GET`; `POST` creates (201 with the new thing) or does something (200 with
  the result); `PATCH` changes (200 with the thing); `DELETE` answers 204. `PUT`
  replaces a whole list. `PUT …/order` takes the ids, answers 204 and is saved by
  `SaveOrder`; what is not named comes after the others, an id that is not on the list is 409 `list_changed`. What goes on in the
  background after the answer is 202. Without a result to show it is 204.
- JSON in camelCase. `data` holds the result, lists that are paged have `links`
  and `meta`. Enums are words (`copyediting`), localized values maps of locale to
  value. Missing values are `null`, not left out.
- Dates are ISO 8601, and the name says which kind it is. A moment ends in `At`
  (`createdAt`, `submittedAt`, `lastLoginAt`), a day without a time in `Date` (`dueDate`,
  `startDate`, `publicationDate`). Filters for the days of a period, both included, end in `From` and
  `Until` (`registeredFrom`). In a table with one row for each day the day is just `date`. The same
  holds for `sort`, fields of settings, options of reports and whatever else a plugin or client sees.
  Columns keep their names, and so do the settings that are stored: `->storedAs('dateStart')`.
- What is true or not begins with `is`, `has` or `can`: `isPublished`, `hasEnded`. A switch that makes
  the application do something, or says what it needs, is a verb: `hideAuthor`, `notifyReaders`, `needsMembership`.
- The same thing has the same name everywhere: `author` who wrote something, `authorsShort` for
  their names in one line, `coverImage`, `abbreviation`, `…Count` for a number, `…Id` and `…Ids`
  for ids. Where it differs from the attribute, a field is renamed and `->storedAs()` keeps the old
  setting, and a request lists it in `ATTRIBUTES`.
- Ids refer to other things (`sectionId`). Embed something (`section: {id, title}`)
  only where the client nearly always needs it, and never a whole tree.
- `PATCH` is a merge patch: `ApiRequest::changes()` with `Model::patch()`.
- Errors are RFC 9457 problems with a stable `code`; validation messages are in
  `errors` by property. 401 not signed in, 403 not allowed, 404 not there or not
  in this journal, 409 not possible in the present state, 422 invalid input.
  A browser that opens a link (`Accept: text/html`) gets a page instead.
- Lists take `page`, `perPage` (30, at most 100), `sort` (`-submittedAt`),
  `search` and named filters, all validated in a request class. The id is always
  the last sort criterion. A filter for yes or no has the rule `boolean` and takes
  `true`, `false`, `1` and `0`.
- Uploads: `POST /api/v2/journals/{journal}/uploads` gives an id that is then
  named in the request that uses the file (`{"uploadId": 12}`).
- Every route has `->can()` or the middleware `public` or `own`.
- Resources list `$abilities`; the client shows what `can` allows.
- Never load in a resource. The controller or query loads all relations.

### Its description

`php artisan ojs:api:document openapi.json` (`omp:` and `ops:` in the others) writes the API as an OpenAPI 3.1 document, with the
fields of the plugins that are installed. It is made from the code by Scramble; `Pkp\Core\OpenApi` adds what Scramble cannot see. So
write the code in a way it can be read:

- Give an array shape or nothing as the `@return` of a method whose array goes into an answer. `array<string, mixed>` hides it.
- Comments above a property of a resource and above a rule of a request become its description. Those above a method of a
  controller become the description of the address.
- `rules()` only uses the address, the user and the current journal. `Pkp\Core\OpenApi\ExampleRoute` has an example of each, so the
  rules can be asked for without a request. What is accepted only at times keeps its type: `[Rule::prohibitedIf(! $isTask), 'boolean']`
  and not `$isTask ? ['boolean'] : ['prohibited']`.
- The comment on a controller becomes the description of its group.
- Comments in the core say "context" and "work". The document makes a journal, a press or a server of the first one.
- `/** @var list<int> */` above a property of a resource helps where the type cannot be seen, as after `pluck()`.

## Tests

What runs in all three applications is tested in `packages/core/tests`, or beside the plugin or the theme. Shared code that a server does not have, or that
needs a journal around it, is tested in `apps/ojs/tests`, where its base classes are, and what a press does differently in `apps/omp/tests`.

- Feature tests through HTTP for every endpoint: it works, input is validated,
  who is refused, another journal's things are not found, number of queries.
- Unit tests for logic with many cases.
- `use Tests\RefreshDatabase;`, not Laravel's trait of that name.
- `tests/run.sh` runs everything in parallel, `tests/run.sh --filter=Category` a part.
  Both print failures only.
- `$this->userWithRole(Role::Manager, $journal)`, `$this->assign(...)`.
- Raw SQL and migrations have to work on PostgreSQL, MySQL and MariaDB. For MySQL:
  `DB_CONNECTION=mysql DB_HOST=… DB_PORT=3306 DB_USERNAME=… DB_DATABASE=ojs_test tests/run.sh`.
  A foreign key to an `increments` column has to be unsigned. For MariaDB see [below](#mariadb).
- Keys and indexes have other names in databases that began with 3.3 or 3.4. A migration that takes one away or changes it
  finds it by its columns, with `Pkp\Core\Upgrade\TableRepair` or `Schema::getForeignKeys()`.
- One database per process: set `DB_DATABASE` to use your own.
- `.github/workflows/tests.yml` runs all of it for the three applications, `nightly.yml` the oldest databases, all upgrades
  and releases behind nginx and Apache. Composer copies the packages there: links to them do not exist in a release.

### MariaDB

The three suites need a user who can create databases, and the server 10.6 or later. In the root:

    export DB_CONNECTION=mariadb DB_HOST=127.0.0.1 DB_PORT=3306 DB_USERNAME=root DB_PASSWORD=… DB_DATABASE=mariadb_test
    mariadb -h 127.0.0.1 -u root -p -e "create database mariadb_test"
    for application in ojs omp ops; do (cd apps/$application && sh tests/run.sh); done
    DB_PREFIX=mariadb_upgrade DATABASES=mariadb sh packages/core/tests/upgrade/all.sh …

What it does otherwise than MySQL, as far as we know:

- Every column that is selected with `group by` has to be named there. MySQL also takes what depends on a key.
- A subquery in `from` cannot use columns from outside of it.
- `information_schema` gives the default of a column as SQL: `NULL` as a word, texts in quotes.
- JSON is a text with a check. `->>` does not exist in raw SQL, the query builder knows both.
- Tables made with a character set but without an order of letters get another one from MariaDB 11.5 on than in MySQL. Name both.
- Lists by name from `information_schema` come in another order ("users" before "user_comments").

With Homebrew: `mariadb@11.8` does not replace `mysql`, but its installation tries to make its tables in the data directory of
`mysql` and leaves two files there (`aria_log*`), which can go. Start it with a data directory, a port and a socket of its own. On macOS
it waits for the disk at every change of a table, also with `innodb_flush_method=nosync`: a suite that takes three minutes had not
finished after twelve. What helped is a small library, loaded with `DYLD_INSERT_LIBRARIES`, in which `fsync` and
`fcntl(F_FULLFSYNC)` do nothing. `nohup` drops this variable, so start the server without it.

## Editorial interface

`packages/core/resources/js/editorial` starts the interface of every application and has the header, the pages (`*Routes.js`)
and entries of the menu that all have; `resources/js/editorial` has what is only in this one: `definition.js` says what it has
instead of something, such as the tabs of the settings, `settingsFields.js` and `extend.js` what it adds. Pages,
managers and components are in `lib/ui-library/src`. `border.test.js` counts the words of journals in what OMP and OPS build. The categories are the
example to copy: `managers/CategoryManager` with `pages/settings/ContextSettingsPage.vue`.

- Laravel serves one page (`packages/core/resources/views/editorial.blade.php`) for all
  addresses in `packages/core/routes/web/editorial.php`. It carries addresses, language and
  token; everything else comes from the API, first `GET me` (`useSessionStore()`).
- A page is a route in `routes.js`, loaded when it is opened. A new first part of
  the address also goes into `$pages` in `routes/web.php`. Inside the application
  navigate with the router, not with `window.location`.
- A manager has: `{Name}Manager.vue`, `{name}ManagerStore.js` (loads, opens, saves),
  `use{Name}ManagerConfig.js` (columns and actions, pure, open to plugins through
  `useExtender()`), `{name}Form.js` and one component per kind of cell. Logic
  that needs neither Vue nor the network is a function in a file of its own, with
  a test beside it. `<script setup>`, no jQuery, no `openLegacyModal`.
- Read and write with `useUrl` and `useFetch`; the result is `data.value.data`.
  Lists with `PkpTable` and `useFetchPaginated`, their state in the address; tabs
  with `useRouteTab`.
- Forms with `useForm`: `initEmptyForm(id, {action, method, toRequest})`, then the
  fields, then `setValues(resource)`. `PkpForm` sends JSON and puts the errors of
  the API at their fields. `toRequest` is for where the API differs from the
  fields. Files: `addFieldUpload`, `addFieldUploadImage`.
- A form in a side panel: `{name}Form.js` has `build{Name}Form(form, {…})`, which fills
  `form`, the functions of `useForm`, and
  `useFormModal().openForm({id, title, build, onSaved})` opens it. It closes after
  saving, says so, and asks before changes are lost. The same form in a page is
  `<BuiltForm :id :build @success>`, settings are `formTab()` of `pages/settings`. All are
  open to plugins, as `builtForm_{id}` and `settingsForm_{id}`.
- A setting that only one application has: a field in its `settingsFields.js`, by the id of the form. A tab of its own is in
  `settingsTabs` of its `definition.js`, see `pages/settings/settingsTabs.js`.
- Used by several: `useConfirmedRequest` (a question, then the request),
  `useSavedOrdering` (`ordering` of `ItemTable`), `useRouteList` (search and page in the
  address), `setCurrentPage` of `useFetchPaginated` (back from an empty page),
  `components/Form/editors` (the buttons of editors), `toPreparedContent`,
  `useEditorFields`, `usePersonFields`, `useMessageFields`, `useRoleLimitFields`.
- `label` of checkboxes and radio buttons is HTML: `escapeHtml()` around names that people
  wrote. That of a select field is text.
- `meta.requires` of a route says who the page is for: `{permission, role, siteAdmin, feature}`. `meta.width` is `wide` or
  `full` for pages with much beside each other, such as the lists of submissions.
- Wait for the options of a form before it opens, or fields are missing for those
  who click quickly.
- The API speaks in words, and so does the browser: `stage === 'review'`. There is
  no `pkp.const`. Compare stages with `isStageBefore()`.
- Buttons follow `can` of the resource, or `can('manageIssues')` of the session
  store where there is no resource yet. Not roles.
- Only literal `t('…')` and `tk('…')` keys from the `.po` files: the build includes
  only messages it finds this way. `npm run storybook-messages` brings new ones to Storybook.
- The stages come from the server (`utils/stages.js`): never write a list of them, a press has one more.
- What only some applications have is behind `journal.features` of the session store (`issues`, `galleys`), which a `ContextFeatures` of the application fills.
- Arabic and Persian run from the right, here and on the public site: `margin-inline-start`,
  `inset-inline-end`, `text-align: start`, `ms-2`, never left and right. `dir="auto"` on the element
  of a title, name or other text that people wrote.
- `npx vite build --config vite.config.editorial.js`, `npx vitest run` here and in
  `lib/ui-library`. Then look at the page in a browser, with the keyboard too.

### The workflow page

`lib/ui-library/src/pages/workflow` is a panel over a list of submissions
(`?workflowSubmissionId=9&workflowMenuKey=…`), the same for editors and authors.
`composables/useWorkflowConfig.js` says which boxes and buttons are on it,
`workflowComponents.js` which component a box is. To put a manager on the page:

1. Add the component to `workflowComponents.js`, and an `item('…')` with its name
   to `useWorkflowConfig.js`. A tab also needs an entry in
   `useWorkflowNavigation.js`.
2. The component takes these props as the API gives them, and nothing else:
   in a stage `submission`, `stage`, `reviewRound` (null outside the review; the
   `FileManager` also `namespace`), in a publication `submission`, `publication`.
   The manager loads its own list, and looks at `can` of what it gets. The page
   already leaves out boxes of stages the user cannot see.
3. After a change that concerns others on the page (status, round, decisions, the
   version) call `triggerDataChange()` of `useDataChanged()`. The page loads the
   submission again, and managers that gave `useDataChanged(callback)` load
   theirs. After a change that only the manager shows, let it load only itself.
4. Do not reach for the store of the page. The rest of the library opens these
   managers elsewhere too.

Windows that buttons of the page and of the dashboards open go into
`submissionActions.js`: `participantAssign: ({submission, stage}, onChange) => …`.
The names the buttons ask for are listed there. Until one is there, the button on
the workflow page cannot be pressed, and the one in a list opens the submission.

Files that go with a message come from `useAttachments(sources)`: `addAttachments(field)`
puts the button and the list on a text field, `getIds()` is what the API takes. A whole
email with templates and recipients is the `Composer`, see `components/Composer/message.js`.
Files to choose from are a `FileSelection`.

The decision page gets `/decision/record/{id}?decision=accept&reviewRoundId=4&ret=…`.
`ret` is the address in the application to go to afterwards with `router.push()`.
Take only a `ret` that begins with one `/`.
