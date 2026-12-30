# OJS as a Laravel application

This branch rewrites Open Journal Systems as a plain Laravel application. What
the software does and its database stay the same. How it is built is new.

The directories `app`, `routes`, `tests` and the like in these documents are those of an application, here of
`apps/ojs`, and `php artisan` and `tests/run.sh` run there. What begins with `packages`, `lib`, `docs` or `npm` is in the
root of the repository, which only has what serves OJS, OMP and OPS.

| Read | For |
|---|---|
| [architecture.md](architecture.md) | how the application is put together and why |
| [core or application?](../core-or-application.md) | where new code goes, before you write it |
| [conventions.md](conventions.md) | how to write a model, an endpoint, a screen, a test |
| [services.md](services.md) | what the areas build on: mail, notifications, files, accounts |
| [models.md](models.md) | all models and enums at a glance |
| [permissions.md](permissions.md) | who may do what, and how to add to it |
| [public-site.md](public-site.md) | the pages for readers: themes, blocks, scripts |
| [plugins.md](plugins.md) | how to extend the application, and how to move an old plugin |
| [operation.md](operation.md) | how to install, upgrade and run it |
| [performance.md](performance.md) | how fast it is with many rows, and rules for queries |
| [decisions/](decisions/README.md) | choices about behaviour that people should review, by area |
| [api-changes/](api-changes/README.md) | old endpoint to new endpoint, by area |
| [parity/](parity/) | how each feature compares with its spec: what differs, and what was not checked |
| [progress.md](progress.md) | what is not done, and what was not tried with the real thing |

The study of the old application is not part of this copy, and the decisions are a selection.
