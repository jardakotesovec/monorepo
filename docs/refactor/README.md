# The applications

OJS, OMP and OPS are plain Laravel applications on one shared core. What the software does and its database are those of 3.6. How it is
built is new. OJS was first, so many examples are of journals. In which order to read is in [docs/README.md](../README.md).

The directories `app`, `routes`, `tests` and the like in these documents are those of an application, `apps/ojs`, `apps/omp` or
`apps/ops`, and `php artisan` and `tests/run.sh` run there. What begins with `packages`, `lib`, `docs` or `npm` is in the
root of the repository, which only has what serves all three.

| Read | For |
|---|---|
| [architecture.md](architecture.md) | how the application is put together and why |
| [core or application?](../core-or-application.md) | where new code goes, before you write it |
| [conventions.md](conventions.md) | how to write a model, an endpoint, a screen, a test |
| [services.md](services.md) | what the areas build on: mail, notifications, files, accounts |
| [models.md](models.md) | all models and enums at a glance |
| [permissions.md](permissions.md) | who may do what, and how to add to it |
| [public-site.md](public-site.md) | the pages for readers: addresses, controllers, blocks, scripts |
| [themes.md](themes.md) | how to make a theme, what it has to have, and how to port an old one |
| [plugins.md](plugins.md) | how to extend the application, and how to move an old plugin |
| [operation.md](operation.md) | how to install, upgrade and run it |
| [performance.md](performance.md) | how fast it is with many rows, and rules for queries |
| [decisions/](decisions/README.md) | choices about behaviour that people should review, by area |
| [api-changes/](api-changes/README.md) | old endpoint to new endpoint, by area |
| [parity/](parity/) | how each feature compares with its spec: what differs, and what was not checked |
| [progress.md](progress.md) | what is not done, and what was not tried with the real thing |

The old code is deleted; `git show c89f9fa9d3:classes/…` shows it, that of OJS. In the root until `018928a0e3`: `git log --follow` goes on behind it.
