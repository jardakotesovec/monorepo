# Open Journal Systems, rewritten on plain Laravel

> **An experiment to look at and talk about, not a release.** It is a snapshot of 24 December 2026: OJS as a plain Laravel 13 application, with the features and the database of 3.6 and the theme Eidos. Try it only with a copy of a database. `lib/ui-library` is part of this branch and no submodule here.

Open Journal Systems (OJS) is open source software developed by the [Public Knowledge Project](https://pkp.sfu.ca/) to manage and publish scholarly journals. [Learn more](https://pkp.sfu.ca/software/ojs/)

It is a [Laravel](https://laravel.com/docs) application with a REST API, an editorial interface in Vue that uses only this API, and a public site in Blade.

## Requirements

- PHP 8.4 or later with the extensions curl, dom, fileinfo, gd, intl, mbstring, pdo_pgsql or pdo_mysql, simplexml, xmlwriter and zip. `ojs:install` names those that are missing.
- PostgreSQL, MySQL or MariaDB. The tests run on PostgreSQL 18 and MySQL 9.4.
- From this source repository also [Composer](https://getcomposer.org/) and Node.js 22.12 or later.

## Installation

    git clone --single-branch --branch ojs-refactor https://github.com/jardakotesovec/monorepo ojs-refactor
    cd ojs-refactor
    composer install --no-dev
    npm install && npm run build
    php artisan ojs:install

The last command asks for the address, the database and the administrator. The document root of the web server is `public/`.

[Running the application](docs/refactor/operation.md) has the rest: web server, upgrade from OJS 3.6, cron and queue worker, monitoring, settings.

## Development

    composer install
    npm install
    php artisan ojs:install --url=http://localhost:8000
    npm run dev               # builds the editorial interface after every change, dev:site the public site
    php artisan serve

With `MAIL_MAILER=log` in `.env` emails go to `storage/logs` instead of `sendmail`. With `SANDBOX=true` nothing calls other services, and jobs run only with `php artisan queue:work`.

| Folder | What is in it |
|---|---|
| `app`, `routes`, `config`, `database`, `resources/views` | the Laravel application |
| `resources/js/editorial`, `lib/ui-library` | the editorial interface |
| `plugins/{name}` | the plugins that come with OJS, the theme `eidos` among them |
| `lang` | translations |
| `docs/refactor` | documentation for developers. Start with [how it is put together](docs/refactor/architecture.md), [conventions](docs/refactor/conventions.md) and [plugins](docs/refactor/plugins.md) |

`php artisan ojs:api:document openapi.json` writes the description of the API.

## Tests

    createdb ojs_refactor_test
    tests/run.sh                      # all PHP tests; --filter=Category for a part
    vendor/bin/pint                   # formats
    vendor/bin/phpstan analyse --memory-limit=3G
    npm test                          # tests of the scripts
    npm run lint

`DB_CONNECTION`, `DB_DATABASE` and the like choose another database, see [conventions](docs/refactor/conventions.md#tests).

## Bugs and feature requests

Please report security problems as our [security policy](SECURITY.md) says, not in public.

All other issues go to [pkp/pkp-lib](https://github.com/pkp/pkp-lib/issues/), ideas for features to the [Community Forum](https://forum.pkp.sfu.ca/). Learn more about how to [report a problem](https://docs.pkp.sfu.ca/dev/contributors/#report-a-problem) and how to [contribute](https://docs.pkp.sfu.ca/dev/contributors/). Everything here is governed by [PKP's Code of Conduct](https://pkp.sfu.ca/code-of-conduct/).

## License

GNU General Public License, see [docs/COPYING](docs/COPYING).
