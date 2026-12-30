# Architecture

What a press and a journal have in common is in `packages/core` (`Pkp\Core\…`), what only a journal has in `apps/ojs/app`. Both have the
same directories. `apps/ojs/app/JournalDefinition.php` tells the core what a journal is. How they work together: [multi-app/prototype.md](../multi-app/prototype.md). Where new code goes:
[core or application?](../core-or-application.md)

## The parts

    Editorial interface (Vue)  ─┐
    Third parties              ─┴─>  API v2  ─┐
                                              ├─>  Actions, Queries  ─>  Models  ─>  Database
    Readers  ─>  Blade pages (Eidos theme)   ─┘         │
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

## Storage

The tables are those of OJS 3.6. `database/migrations/2026_01_01_*` of the core and the application create them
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

## Journal

One installation holds many journals. The journal of a request comes from the
URL, is bound by the route and set in `CurrentJournal`. Queued jobs run with the
journal that was current when they were dispatched. Commands use
`CurrentJournal::run($journal, fn () => ...)`.

Everything that belongs to a journal is reached through it: routes use scoped
bindings, so `/journals/a/categories/7` is a 404 if category 7 belongs to b.

## Permissions

See [permissions.md](permissions.md). In short: `PermissionMatrix` says what a
role may do, `AccessResolver` works out what this user may do here, policies add
the rules that depend on the thing itself, every route names its policy ability,
and the API reports the answers in `can`, so that no client repeats the rules.

*May the user do it* and *is it possible now* are two questions. The first is a
policy and answers 403. The second is checked in the action and answers 409
(`StateConflict`) or, for incomplete input, 422.

## Plugins

See [plugins.md](plugins.md). A plugin is a Laravel service provider in
`plugins/{name}` of the application. All installed plugins are booted; whether one takes effect is
asked for the current journal. That is what makes plugins work in queue workers.

## Languages

The community's `.po` files in `lang/` are the source. `__('submission.title')`
works in PHP and Blade, `t('submission.title')` in Vue. A missing translation
falls back to the journal's and then the site's language.

Localized content is an `Pkp\Core\Support\Localized`. Printed in a template it gives
the best text for the reader.

## Performance

- Lazy loading throws an exception outside production.
- Every list endpoint has a test that asserts the number of queries.
- Permissions for a list are resolved for all of its rows at once
  (`AccessResolver::preload()`).
- Filters and counts happen in SQL, never on a loaded collection.
- Mail, indexing, deposits and exports are queued.
