# Documentation

## You are new here and want to write code

In this order. The first four take an hour, and then you can change something.

1. [README of the repository](../README.md): make one application run, and its tests.
2. [Architecture](refactor/architecture.md): the parts, and one request from the button to the database and back. Open the files it names.
3. [How the three share the core](using-the-core.md): up to "Rules". Three ways in which an application differs, and a table "I want to … → here".
4. [Core or application?](core-or-application.md): one page. Read it again before each new feature.
5. [Conventions](refactor/conventions.md): how a model, an endpoint, a screen and a test are written. Keep it open while you write the first one.

Then what your task needs:

| For | Read |
|---|---|
| who may do what | [permissions.md](refactor/permissions.md) |
| a page for readers | [public-site.md](refactor/public-site.md), and [themes.md](refactor/themes.md) for its look |
| emails, notifications, files, accounts, payments | [services.md](refactor/services.md) |
| which models and enums there are | [models.md](refactor/models.md) |
| a list with many rows | [performance.md](refactor/performance.md) |
| why it behaves so | [refactor/decisions](refactor/decisions/README.md) for all and OJS, [omp.md](shared-core/decisions/omp.md) and [ops.md](shared-core/decisions/ops.md) for the others |

## You want something else

| You want to | Read |
|---|---|
| install, upgrade, look after a server | [operation.md](refactor/operation.md) |
| write a plugin, or move one from version 3 | [plugins.md](refactor/plugins.md) |
| make a theme, or port one from version 3 | [themes.md](refactor/themes.md) |
| use the API, or move a program from API v1 | [api-changes](refactor/api-changes/README.md); `php artisan ojs:api:document openapi.json`, `omp:` and `ops:` write the whole description |
| translate | [for-translators.md](shared-core/for-translators.md) |

## What the rest is

| | |
|---|---|
| [refactor](refactor/README.md) | the documents about the applications. The name is that of the branch in which OJS was written anew |
| shared-core | how OMP and OPS came to it: their decisions, and what they do differently from 3.6 (`parity`) |
| `release-notes` | what was new in each version |
