# Architecture

OJS, OMP and OPS are three Laravel applications in `apps/ojs`, `apps/omp` and `apps/ops`, each with its own database, addresses and
texts. What they have in common is in the package `packages/core` (`Pkp\Core\…`), what only a journal has in `apps/ojs/app` (`App\…`).
Core and applications have the same directories, so a thing that is not in the application is at the same place in the core.

The core calls a journal, press or server a **context**, a section or series a **section**, an article, book or preprint a **work**, and a
galley or publication format a **representation**. An application imports with its own word:
`use Pkp\Core\Models\Context as Press;`.

More about the two halves: [how they share the core](../using-the-core.md), and before you write something new:
[core or application?](../core-or-application.md)

## The parts

    Editorial interface (Vue)  ─┐
    Third parties              ─┴─>  API v2  ─┐
                                              ├─>  Actions, Queries  ─>  Models  ─>  Database
    Readers  ─>  Blade pages (a theme)       ─┘         │
                                                        └─>  Events  ─>  Listeners, Jobs, Plugins

- **API v2** (`routes/api.php`) is the only way in for the editorial interface.
  It has no private endpoints, so whatever the interface can do, a script can.
- **Blade pages** (`routes/web.php`) are for readers: the journal site, login
  and registration, payments, OAI, feeds.
- **Models** (`Models`) are Eloquent models on the existing tables.
- **Actions** (`Actions/{Area}`) change something when this is more than
  saving a model: `PublishPublication`, `RecordDecision`. One class, one public
  method `handle()`, one transaction. API, console, imports and plugins call the
  same action, so a rule exists once.
- **Queries** (`Queries`) build lists with filters and counts.
- **Events** (`Events`) say that something happened. Mail, notifications,
  search index, DOIs and statistics hang on listeners, mostly queued.

## One request from end to end

An editor of a press publishes a book. Open the files on the way; everything else works alike.

| | What happens | Where |
|---|---|---|
| 1 | The page of the workflow asks what is missing, and shows it. The editor confirms, and it sends `POST /api/v2/presses/{press}/submissions/7/publications/9/publish` | `lib/ui-library/src/pages/workflow/publication/publicationActions.js` |
| 2 | The route binds the press, then the submission of this press, then the version of this submission. Another one is a 404. It names the question for the policy: `->can('publish', 'publication')` | `apps/omp/routes/api/versions.php`, included by `routes/api.php` |
| 3 | The policy asks what this user may do with this submission. No: 403 | `Pkp\Core\Policies\PublicationPolicy`, `Pkp\Core\Access\AccessResolver` |
| 4 | The controller asks for problems, those of the core and of plugins, then those of a press. If there are any: 422 | `App\Http\Controllers\Api\BookVersionController`, `Pkp\Core\Publications\PublishingCheck` |
| 5 | The action publishes in one transaction, and says so. If the date of the version is still to come, it only schedules it | `Pkp\Core\Actions\Publications\PublishOnDate`, `PublishPublication` |
| 6 | The event `PublicationPublished` reaches the listeners of the core (search, DOIs, ORCID, emails to authors), of the press (`GiveChaptersTheirLicense`) and of plugins | `Pkp\Core\CoreServiceProvider`, `App\Providers\PressServiceProvider` |
| 7 | What takes long is a job, and runs later as the same press | `Pkp\Core\Jobs\UpdateSearchIndex` |
| 8 | The answer is the version as the API always describes it, with `can`, what the user may do now | `App\Http\Resources\BookVersionResource` |

In OJS an article may have to wait for its issue, so it has its own action around that of the core (`App\Actions\Publications\PublishArticle`). In
OPS authors may post by themselves on some servers (`App\Access\Posting`). Steps 3, 5, 6 and 7 are the same code in all three.

How a page for readers is made is in [public-site.md](public-site.md#how-a-page-is-made).

## Where an application says what it is

- `apps/ojs/app/JournalDefinition.php`, `apps/omp/app/PressDefinition.php` and `apps/ops/app/ServerDefinition.php`: names, tables, stages, decisions, and the
  fields and relations that the application adds to models of the core. Only lists and values.
- `app/Providers/TopicServiceProvider.php`: where the core needs an answer that is code, one line with the class that gives it.
- `routes/api.php`: which areas of the core the application takes in, and what it does itself.
- `resources/js/editorial/definition.js` and `extend.js`: the same for the editorial interface.

## Storage

The tables are those of OJS, OMP and OPS 3.6. `database/migrations/2026_01_01_*` of the core and the application create them
in a new installation; `ojs:upgrade` notes them as run in an existing one, with the batch 0. Older databases go to 3.6 first,
with its own code (`Pkp\Core\Upgrade\LegacyStep`).
Migrations from `2026_02_01` on run in both. They add tables, columns and indexes, and bring some values into a new form.
MySQL cannot undo a migration that was stopped, so each looks for what is there already and can run again.

Most entities have a table and a `*_settings` table with one row per property
and language. A model with the trait `HasSettings` declares these properties as
typed fields:

    Field::html('abstract')->localized()

A field then behaves like a column: `$publication->abstract`, `fill()`,
`isDirty()`, `replicate()`. It is loaded with one query per result set. The same
definition gives the validation rules, the API output and the API documentation,
and plugins add fields in the same way.

Names: `snake_case` in PHP, `camelCase` in the settings table and in JSON.

Numbers in the database become enums (`Enums`). `assoc_type` and `assoc_id`
are polymorphic relations with a morph map (`Pkp\Core\Support\AssocType`).

Dates are stored in the time zone of the site (`APP_TIMEZONE`), as they always
were, and leave the API in ISO 8601 with an offset.

## The current journal, press or server

One installation holds many. The one of a request comes from the
address, is bound by the route as `{context}` and set in `Pkp\Core\Support\CurrentContext`. Queued jobs run with the
one that was current when they were dispatched. Commands use
`app(CurrentContext::class)->run($context, fn () => ...)`.

Everything that belongs to a journal is reached through it: routes use scoped
bindings, so `/journals/a/categories/7` is a 404 if category 7 belongs to b.

## Permissions

See [permissions.md](permissions.md). In short: `PermissionMatrix` says what a
role may do, `AccessResolver` works out what this user may do here, policies add
the rules that depend on the thing itself, every route names its policy ability,
and the API reports the answers in `can`, so that no client repeats the rules.

*May the user do it* and *is it possible now* are two questions. The first is a
policy and answers 403. The second is checked in the action and answers 409
(`StateConflict`) or, for incomplete input, 422. Only the reasons against publishing are collected before, in the controller of the
application, as editors read them all at once: `ArticlePublishingController::check()`.

## Plugins and themes

See [plugins.md](plugins.md) and [themes.md](themes.md). A plugin is a Laravel service provider in
`plugins/{name}` of the application, in `packages/plugins` if it comes with several, or in `installed-plugins` if the server has added it. All installed
plugins are booted; whether one takes effect is
asked for the current context. That is what makes plugins work in queue workers.

## Languages

The community's `.po` files in `lang/` are the source: those of the core, and in the application its own, which win for the same key. `__('submission.title')`
works in PHP and Blade, `t('submission.title')` in Vue. A missing translation
falls back to the language of the context and then of the site.

Localized content is a `Pkp\Core\Support\Localized`. Printed in a template it gives
the best text for the reader.

## Performance

- Lazy loading throws an exception outside production.
- Every list endpoint has a test that asserts the number of queries.
- Permissions for a list are resolved for all of its rows at once
  (`AccessResolver::preload()`).
- Filters and counts happen in SQL, never on a loaded collection.
- Mail, indexing, deposits and exports are queued.
