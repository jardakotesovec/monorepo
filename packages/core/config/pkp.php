<?php

/*
|--------------------------------------------------------------------------
| Settings of every application
|--------------------------------------------------------------------------
|
| Settings of a journal or of the whole site belong in the database, where
| they can be changed in the interface. Here is only what the person who runs
| the server decides. An application says in its own config/pkp.php what is
| only true for it, e.g. its version.
|
*/

return [

    // For trying things out and for demonstrations: no background work and no calls to other services.
    'sandbox' => env('SANDBOX', false),

    /*
    | Where requests come from
    */

    // Hosts the site answers besides those of APP_URL and JOURNAL_URLS, separated by commas. "*" for any.
    'trusted_hosts' => array_filter(array_map(trim(...), explode(',', env('TRUSTED_HOSTS', '')))),

    // Addresses of the load balancers in front of the site, separated by commas. "*" for any.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // Redirect visitors from http to https.
    'force_https' => env('FORCE_HTTPS', false),

    // For calls to other services, e.g. http://user:password@192.168.1.1:8080
    'proxy' => array_filter(['http' => env('PROXY_HTTP'), 'https' => env('PROXY_HTTPS')]),

    // Directories with plugins: those that come with Composer, those that several applications share, those that only
    // this application has, and those of others. With equal names the last one wins. plugin:install and plugin:remove
    // write only into the last.
    'plugins' => [base_path('vendor/pkp'), base_path('vendor/pkp/plugins'), base_path('plugins'), base_path('installed-plugins')],

    // The theme of new contexts and sites, and of those whose own is missing.
    'theme' => 'default',

    /*
    | Work in the background
    */

    // Servers without cron and queue worker: after a page was sent, do what is due.
    'web_runner' => [
        'enabled' => env('WEB_RUNNER', true),
        'max_jobs' => (int) env('WEB_RUNNER_MAX_JOBS', 30),
        'max_seconds' => (int) env('WEB_RUNNER_MAX_SECONDS', 30),
        // Share of memory_limit after which no other job is started.
        'max_memory_percent' => (int) env('WEB_RUNNER_MAX_MEMORY_PERCENT', 80),
        // Seconds between two looks at the schedule.
        'schedule_interval' => (int) env('WEB_RUNNER_SCHEDULE_INTERVAL', 60),
    ],

    // Servers with cron but without queue worker: let cron work off the queue every minute.
    'queue_in_schedule' => env('QUEUE_IN_SCHEDULE', false),

    // Days. 0 keeps them.
    'keep_failed_jobs' => (int) env('KEEP_FAILED_JOBS_DAYS', 180),

    // Ask PKP once a day for the newest version, and say which installation is asking.
    'updates' => [
        'check' => env('CHECK_FOR_UPDATES', true),
        'identify' => env('IDENTIFY_FOR_UPDATES', true),
        // An address on pkp.sfu.ca, each application has its own.
        'url' => null,
    ],

    // Megabytes of files that a user can have uploaded and not used yet. They are deleted after a day.
    'upload_quota' => (int) env('UPLOAD_QUOTA', 2000),

    // Kilobytes of images that a user can put into texts.
    'public_image_quota' => (int) env('PUBLIC_IMAGE_QUOTA', 5000),

    /*
    | Email. How it is sent is in config/mail.php.
    */

    'mail' => [
        // Where messages about undeliverable emails go. Empty: to the address that the email is from.
        'envelope_sender' => env('MAIL_ENVELOPE_SENDER'),
        // Journals may set an address of their own.
        'context_envelope_sender' => env('MAIL_JOURNAL_ENVELOPE_SENDER', false),
        // Send all emails from envelope_sender, and answers to the person who wrote. For servers that
        // are not trusted by the domains of the users (DMARC).
        'from_envelope_sender' => env('MAIL_FROM_ENVELOPE_SENDER', false),
        // %n is the name of the person, %s that of the site.
        'from_name' => env('MAIL_FROM_NAME_FORMAT', '%n via %s'),
    ],

    /*
    | Search for readers. After a change run: php artisan {ojs,omp,ops}:search:rebuild
    */

    'search' => [
        // "database", or the name of an engine that a plugin adds.
        'engine' => env('SEARCH_ENGINE', 'database'),
        // Programs that read files by MIME type, as a list with its arguments, %s for the file. For PDF files:
        // SEARCH_EXTRACTORS='{"application/pdf": ["pdftotext", "-enc", "UTF-8", "-nopgbrk", "%s", "-"]}'
        'extractors' => json_decode(env('SEARCH_EXTRACTORS', '{}'), true) ?? [],
    ],

    /*
    | Harvesters that speak OAI-PMH
    */

    'oai' => [
        'enabled' => env('OAI_ENABLED', true),
        // Part of the identifier of every record, so never change it.
        'repository_id' => env('OAI_REPOSITORY_ID') ?: parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST),
        'max_records' => (int) env('OAI_MAX_RECORDS', 100),
    ],

    /*
    | Formats of dates, as in PHP's date(). Journals can set their own.
    */

    'date_formats' => [
        'date_short' => env('DATE_FORMAT_SHORT', 'Y-m-d'),
        'date_long' => env('DATE_FORMAT_LONG', 'F j, Y'),
        'time' => env('TIME_FORMAT', 'h:i A'),
        'datetime_short' => env('DATETIME_FORMAT_SHORT', 'Y-m-d h:i A'),
        'datetime_long' => env('DATETIME_FORMAT_LONG', 'F j, Y - h:i A'),
    ],

    // Journals with a host of their own: {"path": "https://journal.example.org"}
    'journal_urls' => json_decode(env('JOURNAL_URLS', '{}'), true) ?? [],

    // Elements and attributes that users may use in rich text and in titles.
    'allowed_html' => [
        'text' => env('ALLOWED_HTML', 'a[href|target|title],em,strong,cite,code,ul,ol,li[class],dl,dt,dd,b,i,u,img[src|alt],sup,sub,br,p'),
        'inline' => env('ALLOWED_TITLE_HTML', 'b,i,u,sup,sub'),
    ],

    /*
    | Accounts
    */

    // A file with passwords that nobody may use, one in each line. If the site checks for leaked passwords,
    // it looks there instead of asking api.pwnedpasswords.com.
    'refused_passwords' => env('REFUSED_PASSWORDS_FILE'),

    // Send new users a link and let them in after they have followed it.
    'validate_email' => env('REGISTRATION_VALIDATE_EMAIL', false),

    // Days for which this link works. The account is deleted some time after, 0 keeps it.
    'validate_email_days' => (int) env('REGISTRATION_VALIDATE_EMAIL_DAYS', 14),
    'delete_unvalidated_days' => (int) env('REGISTRATION_DELETE_UNVALIDATED_DAYS', 28),

    // The privacy statement of the site is for all of its journals.
    'sitewide_privacy_statement' => env('SITEWIDE_PRIVACY_STATEMENT', false),

    // Days for which an invitation can be answered.
    'invitation_days' => (int) env('INVITATION_DAYS', 3),

    // Sign out a user whose IP address changes.
    'session_check_ip' => env('SESSION_CHECK_IP', true),

    // Keeps programs away from the forms for visitors.
    'captcha' => [
        'driver' => env('CAPTCHA_DRIVER'), // recaptcha, altcha or empty
        'forms' => [
            'login' => env('CAPTCHA_ON_LOGIN', true),
            'register' => env('CAPTCHA_ON_REGISTER', true),
            'lost_password' => env('CAPTCHA_ON_LOST_PASSWORD', true),
        ],
        'recaptcha' => [
            'site_key' => env('RECAPTCHA_SITE_KEY'),
            'secret_key' => env('RECAPTCHA_SECRET_KEY'),
            'check_host' => env('RECAPTCHA_CHECK_HOST', false),
        ],
        'altcha' => [
            'key' => env('ALTCHA_KEY') ?: env('APP_KEY'),
            'difficulty' => (int) env('ALTCHA_DIFFICULTY', 10000),
        ],
    ],

    // Signs the API keys and the links in emails of versions before 4.
    'legacy_secret' => env('LEGACY_API_KEY_SECRET'),

];
