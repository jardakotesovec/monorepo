# Running the application

For who installs, upgrades and looks after OJS, OMP or OPS. The three are run in the same way. The examples name OJS; the others
have these words in their place:

| | OJS | OMP | OPS |
|---|---|---|---|
| The commands | `php artisan ojs:install` | `omp:install` | `ops:install` |
| The directory in the source code | `apps/ojs` | `apps/omp` | `apps/ops` |
| In the [configuration of nginx](#web-server) | `journals` | `presses` | `contexts` |
| Who publishes | a journal | a press | a server |

Each is an installation of its own, with its own directory, `.env`, database and files. All paths here begin in the directory of the
application, which is the one with `artisan`: that of a release, or in the source code the one from the table.

- [Install](#install), [web server](#web-server), [background work](#background-work)
- [Upgrade from 3.3, 3.4 or 3.5](#upgrade-from-33-34-or-35), [later versions](#later-versions)
- [Watching it](#watching-it), [settings](#settings), [making a release](#making-a-release)

## Install

A release has everything built. With the source code, do first what the [README](../../README.md#begin) says.

    php artisan ojs:install

The database has to be there already, empty, with a user who can make tables in it. The command asks for the address, the
database and the administrator, checks them, writes `.env` and creates the tables. `php artisan ojs:install --help` lists the
options that answer without asking.

PostgreSQL has to be 13 or later, MySQL 8.0, MariaDB 10.6. An older one is refused.

Without a shell: do steps 1 and 2 below and open the site in a browser. It leads to a page with the same questions, which
also asks for the code in the file `storage/app/install-code.txt`. This shows that the server is yours. If you may not read
that file, put one of your own in its place, with at least 24 characters. The page is gone as soon as there is a site.

Then:

1. Point the web server at `public/`, see [Web server](#web-server).
2. Give the user of the web server the right to write to `storage` and `bootstrap/cache`, and to `FILES_DIR` and
   `PUBLIC_FILES_DIR` if they are elsewhere. Run cron, worker and `php artisan` as this user, too.
3. Choose who does the [background work](#background-work).
4. Emails go through `sendmail`. For a mail server set `MAIL_MAILER=smtp` and `MAIL_…` in `.env`.
5. `php artisan optimize` makes every request faster. Do it again after every change of `.env` or the code.
6. Sign in as the administrator. The first journal, press or server is made under Administration.

## Web server

Apache needs `mod_rewrite` and `AllowOverride All` for `public/`, where `.htaccess` has the rules. nginx with PHP-FPM:

    server {
        server_name journals.example.org;
        root /path/to/ojs/public;
        index index.php;
        client_max_body_size 100m;    # as upload_max_filesize and post_max_size of PHP

        location / { try_files $uri /index.php?$query_string; }

        # Uploads are sent by the application, which keeps scripts in them from running.
        # OMP: presses in place of journals. OPS: contexts.
        location ~ ^/(journals|site|index\.php)(/|$) {
            fastcgi_pass unix:/run/php/php-fpm.sock;
            include fastcgi_params;
            fastcgi_param SCRIPT_FILENAME $document_root/index.php;
            fastcgi_param SCRIPT_NAME /index.php;
            fastcgi_read_timeout 300;    # the page that installs takes over a minute with a slow database
        }

        location ~ /\.(?!well-known) { deny all; }
    }

| Case | What to do |
|---|---|
| Below a directory, `https://example.org/journals` | `APP_URL` with the directory. Apache: `Alias /journals /path/to/ojs/public`, or a symbolic link to `public` |
| HTTPS ends at a proxy | `APP_URL` with `https://`, and `TRUSTED_PROXIES` with the addresses of the proxy. Without them the application sees the proxy as the visitor of every page |
| Several sites on one host name, such as OJS and OMP, or with one Redis | Another `SESSION_COOKIE` in each, or another `REDIS_PREFIX`. Otherwise they sign each other's users out, or take each other's jobs |
| More than one host name | `TRUSTED_HOSTS`. Others get the answer 400. A journal, press or server with a host of its own: `JOURNAL_URLS`, which has this name in all three |

## Upgrade from 3.3, 3.4 or 3.5

One command does it, but it needs a shell. An older installation is upgraded to 3.3 first, with the code of 3.3. The
application gets a new directory. Work with copies of the database and the files: then the old installation is the way
back, whatever happens.

1. Stop the old site, its cron and its worker. Let it finish its work first, with the PHP that it runs with:
   - from 3.4 on `php lib/pkp/tools/jobs.php run`. Step 5 refuses while jobs are waiting.
   - in 3.3 `php tools/runScheduledTasks.php plugins/generic/usageStats/scheduledTasksAutoStage.xml`. It reads the logs of usage up to
     yesterday, once a day, and moves them to `usageStats/archive`. Step 5 refuses while older ones are in `usageStats/usageEventLogs`,
     as no new code can read them. Those of 3.4 and 3.5 are read after the upgrade.
2. Copy the database into a new, empty one, and copy `files_dir` and `public_files_dir`. The upgrade changes all of them.
   Leave a backup of the copies, too: the site is down for the time that a second try takes.
3. `php artisan ojs:config:convert /path/to/old/config.inc.php` writes `.env` and says what to check. Put the names of the
   copies into `DB_DATABASE`, `FILES_DIR` and `PUBLIC_FILES_DIR`. The files have to be there before step 5, which moves some
   and forgets pictures that it does not find. The last one must not be the old document root itself. To try it out while the old
   site goes on, add `SANDBOX=true`: then the copy sends no emails and no DOIs, and jobs wait for
   `php artisan queue:work --stop-when-empty`. Take it out when the new site is the real one.
4. Unpack the upgrade tools, `ojs-upgrade-tools-VERSION.tar.gz`, outside of the document root. They are beside the release.
5. `php artisan ojs:upgrade --tools=/path/to/ojs-upgrade-tools --old=/path/to/old`, as the user of the web server. Without a
   terminal add `--force`.
6. Point the web server at the new `public/` and go on with step 2 of [Install](#install). Delete the upgrade tools.

Step 5 has two parts. First the upgrade tools, which are the code of 3.6, take the database to 3.6. They say each step, and
all of their output is in `storage/logs/upgrade-….log`. They send no emails and ask no other server. A large database takes
long: keep the terminal open, for example with `screen`. Then our own migrations run.

On a laptop that had other work as well, a database of 3.3 in MySQL with 20,000 articles and 3 million rows of usage took half
an hour to 3.6, most of it for the usage, and four minutes for the rest. PostgreSQL needed half of that, and no process more
than 110 MB of memory. MySQL writes large tables anew, so there has to be space for the largest one again.
`ojs:database:utf8mb4` took another four minutes, three of them for the usage.

| It says | What to do |
|---|---|
| "The step to 3.6 cannot begin" | Correct what it says, in the old installation or in the copy, and run it again |
| "The step to 3.6 stopped", or "did not reach its end" | This part cannot go on. Correct the reason, copy database and files again into empty places, and run it again |
| Anything after "Found a database of … 3.6" | Run it again. It goes on where it stopped |

Step 5 also corrects what twenty years leave behind in a database: days such as `0000-00-00`, submissions without a language,
lists that were cut off, roles that no version knows, tables of MySQL that are still MyISAM. [install.md](decisions/install.md) says
what becomes of each, from no. 360 on.

Step 5 names the plugins that were switched on and that nothing replaces, with the journals that used them. The
others are on or off as before, see [Where the old plugins are now](plugins.md#where-the-old-plugins-are-now). It also gives all
articles, books or preprints to the queue for the search. Until those jobs are done, readers do not find them by keywords.

OPS: preprints that were scheduled for a day that has passed were never posted by version 3. They go back to the moderators, and `storage/logs` names them.

It also names tables that have fewer rows than before, and themes that are gone. Journals, presses and servers with one of these have
the theme `default` now, which looks as in 3.6. If the theme was [ported](themes.md#porting-a-theme-of-version-3), put it into
`installed-plugins` before step 5, and they keep it.

Three things to look at afterwards, in each journal, press or server:

- **Scripts of your own**, in "Custom Tags", in the footer, in blocks of the sidebar and on custom pages. They run as before, but the
  website has no jQuery, jQuery UI and Bootstrap any more. A script that uses `$` or `jQuery` stops with "$ is not defined". Write it
  without, or load your own copy before it: `<script src="https://…/jquery.min.js"></script>` as the first of the custom tags.
- **A style sheet of your own.** The default theme has the classes of 3.6, so it fits. It does not fit Eidos.
- **Programs that use the API.** There is a new version, see [From API v1 to v2](api-changes/README.md).

Tables of version 3 in MySQL and MariaDB cannot store every character, for example no emoji. The upgrade says so and leaves them:
`php artisan ojs:database:utf8mb4` converts them, now or later. Make a backup and `php artisan down` first, as it writes each table
anew. If two names would become one, it names the table: change one of them and run it again. Then set `DB_CHARSET` and
`DB_COLLATION` in `.env` as it says.

What was published before 3.6 does not know the name and publisher that the journal had then, so its page shows the present
ones. `php artisan ojs:identity {path} --all`, with the path of the journal, writes these down, and with `--year=2001-2012 --set=contextName.en="The Old
Name"` those of other years. References that nobody has looked up yet: `php artisan ojs:references:lookup`.

## Later versions

1. Backup, then `php artisan down`. Stop the worker and cron, and let the old code finish its jobs:
   `php artisan queue:work --stop-when-empty`. If some are left, step 4 refuses and says what to do. With Redis,
   `--discard-jobs` deletes nothing: those that this version cannot run fail, and the administration lists them.
2. Replace the code. Keep `.env`, `storage`, `installed-plugins`, what you have put into `plugins`, and what `FILES_DIR` and `PUBLIC_FILES_DIR` name.
3. `php artisan optimize:clear`
4. `php artisan ojs:upgrade`. It names the plugins whose authors have not tried them with this version. `php artisan plugin:install`
   takes newer ones, see "Handing it out" in [plugins.md](plugins.md).
5. `php artisan optimize`, `php artisan up`

## Background work

Emails, deposits and other slow things are jobs in a queue. Recurring tasks are in `routes/console.php` of the application
and of the core. Who runs them:

| Server | Do this |
|---|---|
| Cron and a process manager | cron: `* * * * * cd /path/to/ojs && php artisan schedule:run`; worker: `php artisan queue:work --tries=3 --backoff=5`; `WEB_RUNNER=false`. After a change of `.env`: `php artisan queue:restart` |
| Cron only | the same line for cron, `QUEUE_IN_SCHEDULE=true`, `WEB_RUNNER=false` |
| Neither | nothing. After a page was sent, the same process does what is due. `WEB_RUNNER_MAX_SECONDS` and `WEB_RUNNER_MAX_JOBS` limit it |

Without PHP-FPM or LiteSpeed the visitor waits for this work, so use cron there.

If worker or cron are missing with `WEB_RUNNER=false`, the pages of the administration say so.

Redis can have the jobs, the cache and the sessions: `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, with
`REDIS_…` for the server. PHP needs its extension `redis`, for the worker and cron as well. Sign in again after a change of the
sessions, and let the queue get empty before a change of its place.

`php artisan schedule:list` shows the recurring tasks. What is not needed any more is deleted once a day: uploads that
were not used, results of imports and exports, expired invitations, tokens and cache files, failed jobs after
`KEEP_FAILED_JOBS_DAYS`. Logs are kept for `LOG_DAILY_DAYS`. These stay and grow: the log of emails and events of a submission, and the logs of usage in `FILES_DIR/usageStats/archive`.

## Watching it

- `GET /up` answers 200 if the database and the files can be used, otherwise 500. Ask under the address of the site,
  others get 400.
- Administrators see versions, the queue and the last run of every task under `GET /api/v2/site/system`.
- `php artisan queue:failed` and `queue:retry`, or the same in the administration.
- Logs are in `storage/logs`, one file for each day. What matters for security is in `audit-….log`.

## Settings

`.env` has the settings of the server, `vendor/pkp/core/.env.example` explains each. Those of `php artisan optimize` count until it runs
again.

## Making a release

In the root of the repository. `.gitattributes` there and in each application leaves out what only development needs. `VERSION` is a tag:

    npm ci && npm run build:ojs && npm run build:omp && npm run build:ops
    sh packages/core/bin/release.sh ojs VERSION /tmp/ojs-VERSION
    DB_DATABASE=try sh packages/core/tests/installation/release.sh /tmp/ojs-VERSION
    tar -czf ojs-VERSION.tar.gz -C /tmp ojs-VERSION

The second line makes the directory: that of the application, the packages in its `vendor`, without symbolic links, and the
documents and the license from the root. The third one installs it by page and by command, in
PostgreSQL and MySQL, and leaves it as it was. With `SERVER=nginx` or `SERVER=apache` it does so behind this server, with the
configuration from [above](#web-server), and with `REDIS_PORT=6379` it uses Redis. The number of the version is `version` in `config/pkp.php`. It can be any:
which databases began with version 3 is a fact in them (`OldContexts::exist()`).

The upgrade tools are made from a checkout of the last commit of 3.6 with its submodules, once for each application, and
published beside the release:

    sh packages/core/bin/upgrade-tools.sh ojs /path/to/ojs-3.6 /tmp/ojs-upgrade-tools
    tar -czf ojs-upgrade-tools-VERSION.tar.gz -C /tmp ojs-upgrade-tools
    sh packages/core/tests/upgrade/all.sh …

The last script takes databases of 3.3, 3.4 and 3.5 the whole way and compares them with a new installation. Whoever takes a
later commit of 3.6 looks for migrations that are new there: our first ones, `2026_01_01_*`, have to make the same tables.
