# OJS, OMP and OPS

> **An experiment to look at and talk about, not a release.** OJS, OMP and OPS as three plain Laravel 13 applications on one shared core, with the features and the databases of 3.6 and the default theme in Blade. It goes on from the branch [`ojs-refactor`](https://github.com/jardakotesovec/monorepo/tree/ojs-refactor), which has OJS alone. Try it only with a copy of a database. `lib/ui-library` is part of this branch and no submodule here.

## Read first

| | |
|---|---|
| [Core or application?](docs/core-or-application.md) | where new code goes, and why |
| [What the core asks](docs/shared-core/questions.md) | every place where the core needs an answer from an application, with examples |
| [What people will notice](docs/shared-core/for-the-owner.md) | the differences from 3.6 that are on purpose. **?** marks what still needs a decision |
| [How hard it became to read](docs/shared-core/readability.md) | OJS before and after the core was taken out of it |
| Differences in detail | decisions for [OJS and all](docs/refactor/decisions/README.md), [OMP](docs/shared-core/decisions/omp.md), [OPS](docs/shared-core/decisions/ops.md) |

The documents are a selection: some entries, working notes and the study of the old applications are left out, so a few numbers and names lead nowhere.

To compare with `ojs-refactor`: OJS moved from the root to `apps/ojs`, and what is shared from there to `packages/core`. Git finds most of it: `git diff -M50% --stat origin/ojs-refactor origin/shared-core -- app apps/ojs/app packages/core/src`.

[Open Journal Systems](https://pkp.sfu.ca/software/ojs/), [Open Monograph Press](https://pkp.sfu.ca/software/omp/) and [Open Preprint Systems](https://pkp.sfu.ca/software/ops/) are open source software of the [Public Knowledge Project](https://pkp.sfu.ca/) to manage and publish journals, books and preprints.

They are three [Laravel](https://laravel.com/docs) applications on one shared core, each with a REST API, an editorial interface in Vue that uses only this API, and a public site in Blade.

## Begin

PHP 8.4 or later, PostgreSQL 13, MySQL 8.0 or MariaDB 10.6 or later, [Composer](https://getcomposer.org/) and Node.js 22.12 or later. Once for all three:

    git clone --single-branch --branch shared-core https://github.com/jardakotesovec/monorepo shared-core && cd shared-core
    npm install

| OJS | OMP | OPS |
|---|---|---|
| `npm run build:ojs` | `npm run build:omp` | `npm run build:ops` |
| `cd apps/ojs && composer install` | `cd apps/omp && composer install` | `cd apps/ops && composer install` |
| `php artisan ojs:install` | `php artisan omp:install` | `php artisan ops:install` |

The last command says which extensions of PHP are missing, and asks for the address, the database and the administrator. With the address `http://localhost:8000`, `php artisan serve` shows the site. A real server points to `public/` in the directory of the application.

A release has one application with everything built, so there only the last command is needed.

[Running the application](docs/refactor/operation.md) has the rest: web server, upgrade from 3.3, 3.4 and 3.5, cron and queue worker, monitoring, settings.

## What is where

| Folder | What is in it |
|---|---|
| `apps/ojs`, `apps/omp`, `apps/ops` | the applications, each with its `.env`, `app`, `routes`, `config`, `database`, `lang`, `plugins`, `public` and `tests` |
| `packages/core` | what all of them have in common. Start with [how they share it](docs/using-the-core.md), above all its table "I want to … → here" |
| `packages/default-theme`, `packages/eidos` | the themes. Eidos is only for OJS |
| `packages/galleys` | the galleys of articles and preprints, for OJS and OPS |
| `packages/review-export` | reviews as XML, HTML and PDF, for OJS and OMP |
| `packages/plugins` | plugins that come with more than one application |
| `lib/ui-library` | components and pages of the editorial interface |
| `docs` | documentation. [In which order to read it](docs/README.md), for developers and for everybody else |
| `docs/core-or-application.md` | where new code goes: into the core or into an application. Read it before you write a feature |

The root has only what serves all three: the scripts, which are built, checked and tested here, and the documents.

## Work on it

In the directory of an application:

    php artisan serve
    createdb ojs_test                 # once
    DB_DATABASE=ojs_test sh tests/run.sh    # all PHP tests; --filter=Category for a part. They empty this database
    composer lint                     # formats, also the packages
    composer analyse

In the root:

    npm run dev:ojs                   # builds the editorial interface after every change, dev:ojs:site the public site
    npm test                          # tests of the scripts
    npm run lint

The tests take PostgreSQL. `DB_CONNECTION` and the like choose another one, see [conventions](docs/refactor/conventions.md#tests).

The installer writes `.env` for a real server. To write code, set there

    APP_ENV=local         # strict about mistakes in the code, reads .po files after every change
    APP_DEBUG=true        # shows errors with their causes
    SANDBOX=true          # emails go to storage/logs, nothing calls other services, jobs run only with php artisan queue:work

`php artisan ojs:api:document openapi.json` writes the description of the API, `omp:` and `ops:` those of the others.

A change of a package needs the tests of all applications that have it.

## Bugs and feature requests

Please report security problems as our [security policy](SECURITY.md) says, not in public.

All other issues go to [pkp/pkp-lib](https://github.com/pkp/pkp-lib/issues/), ideas for features to the [Community Forum](https://forum.pkp.sfu.ca/). Learn more about how to [report a problem](https://docs.pkp.sfu.ca/dev/contributors/#report-a-problem) and how to [contribute](https://docs.pkp.sfu.ca/dev/contributors/). Everything here is governed by [PKP's Code of Conduct](https://pkp.sfu.ca/code-of-conduct/).

## License

GNU General Public License, see [docs/COPYING](docs/COPYING).
