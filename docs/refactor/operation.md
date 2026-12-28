# Running the application

## Install

A release has everything built. With the source code, do first what the [README](../../README.md#installation) says.

    php artisan ojs:install

The command asks for the address, the database and the administrator, checks them, writes `.env` and creates the
tables. `php artisan ojs:install --help` lists the options that answer without asking. Then:

1. Point the web server at `public/`, see [Web server](#web-server).
2. Give the user of the web server the right to write to `storage` and `bootstrap/cache`, and to `FILES_DIR` and
   `PUBLIC_FILES_DIR` if they are elsewhere. Run cron, worker and `php artisan` as this user, too.
3. Choose who does the [background work](#background-work).
4. Emails go through `sendmail`. For a mail server set `MAIL_MAILER=smtp` and `MAIL_…` in `.env`.
5. `php artisan optimize` makes every request faster. Do it again after every change of `.env` or the code.

## Web server

Apache needs `mod_rewrite` and `AllowOverride All` for `public/`, where `.htaccess` has the rules. nginx with PHP-FPM:

    server {
        server_name journals.example.org;
        root /path/to/ojs/public;
        index index.php;
        client_max_body_size 100m;    # as upload_max_filesize and post_max_size of PHP

        location / { try_files $uri /index.php?$query_string; }

        # Uploads are sent by the application, which keeps scripts in them from running.
        location ~ ^/(journals|site|index\.php)(/|$) {
            fastcgi_pass unix:/run/php/php-fpm.sock;
            include fastcgi_params;
            fastcgi_param SCRIPT_FILENAME $document_root/index.php;
            fastcgi_param SCRIPT_NAME /index.php;
        }

        location = /oai2.xsl { types { } default_type application/xml; }
        location ~ /\. { deny all; }
    }

| Case | What to do |
|---|---|
| Below a directory, `https://example.org/journals` | `APP_URL` with the directory. Apache: `Alias /journals /path/to/ojs/public`, or a symbolic link to `public` |
| HTTPS ends at a proxy | `APP_URL` with `https://`, and `TRUSTED_PROXIES` with the addresses of the proxy. Without them the application sees the proxy as the visitor of every page |
| More than one host name | `TRUSTED_HOSTS`. Others get the answer 400. A journal with a host of its own: `JOURNAL_URLS` |

## Upgrade from OJS 3.6

The application gets a new directory. The old one stays: the files of the journals can stay there, and it is the way back.

1. Stop the old site, its cron and its worker. Let it finish its jobs: `php lib/pkp/tools/jobs.php run`.
2. Make a backup of the database and the files. The upgrade changes the database in place, and 3.6 cannot write to it
   afterwards. To go back, restore the backup.
3. `php artisan ojs:config:convert /path/to/config.inc.php` writes `.env` and says what to check. `FILES_DIR` and
   `PUBLIC_FILES_DIR` are those of the old site.
4. `php artisan ojs:upgrade`. Without a terminal add `--force`.
5. Point the web server at the new `public/` and go on with step 2 of [Install](#install).

Step 4 names the plugins of 3.6 that were switched on and that nothing replaces, with the journals that used them. The
others are on or off as before, see "Where the old plugins are now" in [plugins.md](plugins.md). It also gives all
articles to the queue for the search. Until those jobs are done, readers do not find them by keywords.

If something interrupts `ojs:upgrade`, run it again: it goes on where it stopped.

## Later versions

1. Backup, then `php artisan down`
2. Replace the code. Keep `.env`, `storage`, own plugins, and what `FILES_DIR` and `PUBLIC_FILES_DIR` name.
3. `php artisan optimize:clear`
4. `php artisan ojs:upgrade`
5. `php artisan optimize`, `php artisan up`

## Background work

Emails, deposits and other slow things are jobs in a queue. Recurring tasks are in `routes/console.php`. Who runs them:

| Server | Do this |
|---|---|
| Cron and a process manager | cron: `* * * * * cd /path/to/ojs && php artisan schedule:run`; worker: `php artisan queue:work --tries=3 --backoff=5`; `WEB_RUNNER=false`. After a change of `.env`: `php artisan queue:restart` |
| Cron only | the same line for cron, `QUEUE_IN_SCHEDULE=true`, `WEB_RUNNER=false` |
| Neither | nothing. After a page was sent, the same process does what is due. `WEB_RUNNER_MAX_SECONDS` and `WEB_RUNNER_MAX_JOBS` limit it |

Without PHP-FPM or LiteSpeed the visitor waits for this work, so use cron there.

If worker or cron are missing with `WEB_RUNNER=false`, the pages of the administration say so.

What is not needed any more is deleted once a day: uploads that were not used, results of imports and exports, expired
invitations, tokens and cache files, failed jobs after `KEEP_FAILED_JOBS_DAYS`. Logs are kept for `LOG_DAILY_DAYS`. These
stay and grow: the log of emails and events of a submission, and the logs of usage in `FILES_DIR/usageStats/archive`.

## Watching it

- `GET /up` answers 200 if the database and the files can be used, otherwise 500. Ask under the address of the site,
  others get 400.
- Administrators see versions, the queue and the last run of every task under `GET /api/v2/site/system`.
- `php artisan queue:failed` and `queue:retry`, or the same in the administration.
- Logs are in `storage/logs`, one file for each day. What matters for security is in `audit-….log`.

## Settings

`.env` has the settings of the server, `.env.example` explains each. Those of `php artisan optimize` count until it runs
again.

## Making a release

`.gitattributes` leaves out what only development needs. `VERSION` is a tag:

    npm ci && npm run build
    git archive --prefix=ojs-VERSION/ VERSION | tar -x -C /tmp
    composer install --no-dev --optimize-autoloader --working-dir=/tmp/ojs-VERSION
    cp -R public/build public/build-site /tmp/ojs-VERSION/public/
    tar -czf ojs-VERSION.tar.gz -C /tmp ojs-VERSION
