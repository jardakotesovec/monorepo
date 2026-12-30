<?php

namespace Pkp\Core\Upgrade;

use DateTimeZone;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Str;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Support\EnvFile;

/** Turns the config.inc.php of version 3 into the variables of a .env file. */
final class ConfigConverter
{
    private const array ON = ['on', 'true', 'yes', '1'];

    /** Settings that mean the same and only have a new name. */
    private const array SAME = [
        'security.cipher' => 'APP_CIPHER',
        'general.session_cookie_name' => 'SESSION_COOKIE',
        'general.session_samesite' => 'SESSION_SAME_SITE',
        'general.session_cookie_path' => 'SESSION_PATH',
        'general.user_validation_period' => 'REGISTRATION_DELETE_UNVALIDATED_DAYS',
        'database.host' => 'DB_HOST',
        'database.port' => 'DB_PORT',
        'database.username' => 'DB_USERNAME',
        'database.password' => 'DB_PASSWORD',
        'database.name' => 'DB_DATABASE',
        'database.unix_socket' => 'DB_SOCKET',
        'security.api_key_secret' => 'LEGACY_API_KEY_SECRET',
        'security.allowed_html' => 'ALLOWED_HTML',
        'security.allowed_title_html' => 'ALLOWED_TITLE_HTML',
        'email.smtp_server' => 'MAIL_HOST',
        'email.smtp_port' => 'MAIL_PORT',
        'email.smtp_username' => 'MAIL_USERNAME',
        'email.smtp_password' => 'MAIL_PASSWORD',
        'email.default_envelope_sender' => 'MAIL_FROM_ADDRESS',
        'email.validation_timeout' => 'REGISTRATION_VALIDATE_EMAIL_DAYS',
        'invitations.expiration_days' => 'INVITATION_DAYS',
        'logs.log_level' => 'LOG_LEVEL',
        'logs.log_stacks' => 'LOG_STACK',
        'logs.log_daily_days' => 'LOG_DAILY_DAYS',
        'files.public_user_dir_size' => 'PUBLIC_IMAGE_QUOTA',
        'oai.repository_id' => 'OAI_REPOSITORY_ID',
        'oai.oai_max_records' => 'OAI_MAX_RECORDS',
        'proxy.http_proxy' => 'PROXY_HTTP',
        'proxy.https_proxy' => 'PROXY_HTTPS',
        'queues.job_runner_max_jobs' => 'WEB_RUNNER_MAX_JOBS',
        'queues.job_runner_max_execution_time' => 'WEB_RUNNER_MAX_SECONDS',
        'queues.delete_failed_jobs_after' => 'KEEP_FAILED_JOBS_DAYS',
        'schedule.task_runner_interval' => 'WEB_RUNNER_SCHEDULE_INTERVAL',
        'captcha.recaptcha_public_key' => 'RECAPTCHA_SITE_KEY',
        'captcha.recaptcha_private_key' => 'RECAPTCHA_SECRET_KEY',
        'captcha.altcha_encrypt_number' => 'ALTCHA_DIFFICULTY',
    ];

    private const array DATE_FORMATS = [
        'general.date_format_short' => 'DATE_FORMAT_SHORT',
        'general.date_format_long' => 'DATE_FORMAT_LONG',
        'general.time_format' => 'TIME_FORMAT',
        'general.datetime_format_short' => 'DATETIME_FORMAT_SHORT',
        'general.datetime_format_long' => 'DATETIME_FORMAT_LONG',
    ];

    /** Before 3.4 they were written for strftime(). This is the list of 3.4. */
    private const array FROM_STRFTIME = [
        '%%' => '%', '%h' => 'M', '%d' => 'd', '%a' => 'D', '%e' => 'j', '%A' => 'l', '%u' => 'N', '%w' => 'w', '%U' => 'W', '%B' => 'F', '%m' => 'm',
        '%b' => 'M', '%Y' => 'Y', '%y' => 'y', '%P' => 'a', '%p' => 'A', '%l' => 'g', '%k' => 'G', '%I' => 'h', '%H' => 'H', '%M' => 'i', '%S' => 's', '%Z' => 'T',
    ];

    /** On or off, with the same meaning. */
    private const array SWITCHES = [
        'general.show_upgrade_warning' => 'CHECK_FOR_UPDATES',
        'general.enable_beacon' => 'IDENTIFY_FOR_UPDATES',
        'general.sitewide_privacy_statement' => 'SITEWIDE_PRIVACY_STATEMENT',
        'general.sandbox' => 'SANDBOX',
        'security.force_ssl' => 'FORCE_HTTPS',
        'security.session_check_ip' => 'SESSION_CHECK_IP',
        'security.session_expire_on_close' => 'SESSION_EXPIRE_ON_CLOSE',
        'email.require_validation' => 'REGISTRATION_VALIDATE_EMAIL',
        'logs.log_audit' => 'LOG_AUDIT',
        'oai.oai' => 'OAI_ENABLED',
        'queues.process_jobs_at_task_scheduler' => 'QUEUE_IN_SCHEDULE',
        'captcha.recaptcha_enforce_hostname' => 'RECAPTCHA_CHECK_HOST',
    ];

    /** Settings that can go, and why. */
    private const array NOT_NEEDED = [
        'general.installed' => 'the database tells',
        'general.app_env' => 'APP_ENV is production',
        'general.strict' => 'errors go to the log',
        'general.timezone' => 'time_zone is used',
        'general.allow_url_fopen' => 'HTTP calls do not use it',
        'general.restful_urls' => 'addresses never have index.php in them',
        'general.disable_path_info' => 'addresses are always paths',
        'general.enable_minified' => 'scripts are always built',
        'database.debug' => 'use php artisan db:monitor or a debugging tool',
        'database.persistent' => 'connections are not kept',
        'cache.default' => 'the cache is in storage/framework/cache, see CACHE_STORE',
        'cache.path' => 'the cache is in storage/framework/cache, see CACHE_STORE',
        'cache.compiled' => 'templates are compiled into storage/framework',
        'cache.web_cache' => 'pages are fast enough without',
        'cache.web_cache_hours' => 'pages are fast enough without',
        'finfo.mime_database_path' => 'PHP brings its own database',
        'security.encryption' => 'passwords are hashed with bcrypt',
        'security.salt' => 'passwords have a salt of their own',
        'security.cookie_encryption' => 'cookies are always encrypted',
        'interface.items_per_page' => 'it is in the settings of the website',
        'interface.page_links' => 'it is in the settings of the website',
        'interface.navigation_menu_max_depth' => 'menus have two levels',
        'cli.tar' => 'PHP unpacks archives itself',
        'cli.xslt_command' => 'PHP does this itself',
        'cli.xslt_parameter_option' => 'PHP does this itself',
        'debug.show_stacktrace' => 'APP_DEBUG=true shows errors, but never in production',
        'debug.display_errors' => 'APP_DEBUG=true shows errors, but never in production',
        'debug.deprecation_warnings' => 'see LOG_DEPRECATIONS_CHANNEL',
        'debug.log_web_service_info' => 'see LOG_LEVEL',
        'queues.default_queue' => 'there is one queue',
        'queue.default_queue' => 'there is one queue',
        'queues.job_runner_cross_request_lock' => 'there is always one runner at a time',
        'schedule.scheduled_tasks_report_error_only' => 'the administration shows the last run of every task, errors go to the log',
        'search.search_index_name' => 'the search uses the index of the database',
        'search.min_word_length' => 'the search uses the index of the database',
        'search.results_per_keyword' => 'the search uses the index of the database',
        // Of 3.3 to 3.5
        'general.citation_checking_max_processes' => 'references are looked up by the queue',
        'general.scheduled_tasks' => 'visitors keep the tasks going, or cron, see WEB_RUNNER',
        'general.scheduled_tasks_report_error_only' => 'the administration shows the last run of every task, errors go to the log',
        'cache.object_cache' => 'the cache is in storage/framework/cache, see CACHE_STORE',
        'cache.cache' => 'the cache is in storage/framework/cache, see CACHE_STORE',
        'cache.memcache_hostname' => 'the cache is in storage/framework/cache, see CACHE_STORE',
        'cache.memcache_port' => 'the cache is in storage/framework/cache, see CACHE_STORE',
        'i18n.client_charset' => 'pages are always in UTF-8',
        'files.filename_revision_match' => 'files are never found by their names',
        'email.time_between_emails' => 'the queue sends emails one after the other',
        'email.max_recipients' => 'everybody gets an email of their own',
        'search.result_cache_hours' => 'the search uses the index of the database',
        'cli.egrep' => 'PHP does this itself',
        'cli.gzip' => 'PHP does this itself',
        'security.allow_plugin_install' => 'plugins are installed on the server, not in the browser',
    ];

    /** The setting is without effect if it has this value. */
    private const array HARMLESS = [
        'search.driver' => 'database',
        'files.umask' => '0022',
        'security.force_login_ssl' => 'off',
        'security.filter_galley_html' => 'off',
    ];

    /** @var array<string, string> by section.name */
    private array $settings;

    /** @var array<string, string> addresses of single contexts by path */
    private array $contextUrls = [];

    /** @var array<string, list<string>> programs that read files for the search, by MIME type */
    private array $extractors = [];

    /** @var array<string, true> */
    private array $used = [];

    private readonly string $key;

    public function __construct(string $config, private readonly string $oldRoot)
    {
        $this->settings = $this->parse($config);
        // Versions before 3.5 had none.
        $this->key = $this->get('general.app_key') ?: 'base64:'.base64_encode(Encrypter::generateKey($this->get('security.cipher') ?: 'aes-256-cbc'));
    }

    /** @return array<string, string> */
    public function variables(): array
    {
        $variables = [];

        foreach (self::SAME as $setting => $variable) {
            $variables[$variable] = $this->get($setting);
        }

        foreach (self::SWITCHES as $setting => $variable) {
            $variables[$variable] = $this->switch($setting);
        }

        foreach (self::DATE_FORMATS as $setting => $variable) {
            $variables[$variable] = $this->dateFormat($this->get($setting));
        }

        $variables = [
            ...$variables,
            ...$this->database(),
            ...$this->requests(),
            ...$this->mail(),
            ...$this->background(),
            ...$this->captcha(),
        ];

        $variables['APP_ENV'] = 'production';
        $variables['APP_KEY'] = $this->key;
        $variables['APP_LOCALE'] = Languages::renamed()[$this->get('i18n.locale')] ?? $this->get('i18n.locale');
        $variables['APP_TIMEZONE'] = $this->timeZone();
        $variables['APP_DEBUG'] = 'false';
        $variables['APP_URL'] = rtrim($this->get('general.base_url'), '/');
        $urls = array_filter($this->contextUrls, $this->hasOwnHost(...));
        $variables['JOURNAL_URLS'] = $urls === [] ? '' : json_encode($urls, JSON_UNESCAPED_SLASHES);
        $variables['SEARCH_EXTRACTORS'] = $this->extractors === [] ? '' : json_encode($this->extractors, JSON_UNESCAPED_SLASHES);
        $variables['FILES_DIR'] = $this->absolute($this->get('files.files_dir'));
        // They stay where they are.
        $variables['PUBLIC_FILES_DIR'] = $this->absolute($this->get('files.public_files_dir') ?: 'public');
        $variables['SESSION_LIFETIME'] = $this->days('general.session_lifetime');
        $variables['SESSION_SECURE_COOKIE'] = $this->isOn('security.force_ssl') ? 'true' : '';
        $variables['AUTH_REMEMBER_MINUTES'] = $this->days('security.remember_me_lifetime');
        $variables['AUTH_PASSWORD_TIMEOUT'] = $this->multiply('security.password_timeout', 60);
        $variables['AUTH_PASSWORD_RESET_MINUTES'] = $this->multiply('security.reset_seconds', 1 / 60);
        $variables['LOG_CHANNEL'] = $this->get('logs.log_channel');

        return array_filter($variables, fn (string $value) => $value !== '');
    }

    /** What was a word for strftime(), as in "%d de %B", has to stay one. */
    private function dateFormat(string $format): string
    {
        return str_contains($format, '%')
            ? preg_replace_callback('/%.|[a-z]/i', fn (array $match) => self::FROM_STRFTIME[$match[0]] ?? "\\$match[0]", $format)
            : $format;
    }

    /** Version 3 also took the name of a place, "Port of Spain" for America/Port_of_Spain. */
    private function timeZone(): string
    {
        $name = $this->get('general.time_zone');

        return array_find(DateTimeZone::listIdentifiers(), fn (string $zone) => strcasecmp(str_replace('_', ' ', Str::after($zone, '/')), $name) === 0) ?? $name;
    }

    /** @return array<string, string> */
    private function database(): array
    {
        $connection = match (strtolower($this->get('database.driver'))) {
            'postgres', 'postgres7', 'postgres8', 'postgres9', 'postgres64', 'pgsql' => 'pgsql',
            'mariadb' => 'mariadb',
            default => 'mysql',
        };
        $variables = ['DB_CONNECTION' => $connection];

        // The tables were made with it. Another one would refuse to compare their columns.
        $charset = $this->get('i18n.connection_charset') ?: 'utf8';
        $collation = $this->get('database.collation') ?: "{$charset}_general_ci";

        if ($connection !== 'pgsql') {
            $variables += ['DB_CHARSET' => $charset, 'DB_COLLATION' => $collation];
        }

        if ($this->isOn('database.secure') && $certificate = $this->get('database.capath')) {
            $variables += $connection === 'pgsql'
                ? ['DB_SSLROOTCERT' => $certificate, 'DB_SSLMODE' => $this->isOff('database.verify') ? 'require' : 'verify-full']
                : ['MYSQL_ATTR_SSL_CA' => $certificate];
        }

        return $variables;
    }

    private function hasOwnHost(string $url): bool
    {
        $hosts = array_map(fn (string $url) => strtolower((string) parse_url($url, PHP_URL_HOST)), [$this->get('general.base_url'), ...array_values($this->contextUrls)]);

        return count(array_keys($hosts, strtolower((string) parse_url($url, PHP_URL_HOST)), true)) === 1;
    }

    /** @return array<string, string> */
    private function requests(): array
    {
        $hosts = json_decode($this->get('general.allowed_hosts'), true);

        return [
            'TRUSTED_HOSTS' => is_array($hosts) ? implode(',', array_filter($hosts, is_string(...))) : '',
            'TRUSTED_PROXIES' => $this->isOn('general.trust_x_forwarded_for') ? '*' : '',
        ];
    }

    /** @return array<string, string> */
    private function mail(): array
    {
        // Before 3.4 there was only this switch.
        $usual = $this->isOn('email.smtp') ? 'smtp' : '';
        $mailer = strtolower($this->get('email.default')) ?: $usual;
        $variables = [];
        $variables['MAIL_MAILER'] = $mailer === 'phpmailer' ? 'sendmail' : $mailer;
        $variables['MAIL_SENDMAIL_PATH'] = $this->get('email.sendmail_path');
        $variables['MAIL_VERIFY_PEER'] = $this->isOn('email.smtp_suppress_cert_check') ? 'false' : '';
        $variables['MAIL_SCHEME'] = match (strtolower($this->get('email.smtp_auth'))) {
            'ssl' => 'smtps',
            default => '',
        };

        $envelopeSender = $this->get('email.default_envelope_sender');
        $isForced = $this->isOn('email.force_default_envelope_sender') && $envelopeSender !== '';
        $contextsMaySet = $this->isOn('email.allow_envelope_sender') && ! $isForced;
        $variables['MAIL_ENVELOPE_SENDER'] = $isForced || $contextsMaySet ? $envelopeSender : '';
        $variables['MAIL_JOURNAL_ENVELOPE_SENDER'] = $contextsMaySet ? 'true' : '';
        $variables['MAIL_FROM_ENVELOPE_SENDER'] = $this->isOn('email.force_dmarc_compliant_from') && $isForced ? 'true' : '';
        $variables['MAIL_FROM_NAME_FORMAT'] = $this->get('email.dmarc_compliant_from_displayname');

        // Nothing may leave a sandbox.
        return $this->isOn('general.sandbox') ? ['MAIL_MAILER' => 'log'] : $variables;
    }

    /** @return array<string, string> */
    private function background(): array
    {
        // Both are on if nothing is said.
        $runners = [$this->isOff('queues.job_runner'), $this->isOff('schedule.task_runner')];
        // It could also be "128M".
        $memory = rtrim($this->get('queues.job_runner_max_memory'), '% ');

        return [
            'WEB_RUNNER' => $runners === [true, true] ? 'false' : '',
            'WEB_RUNNER_MAX_MEMORY_PERCENT' => ctype_digit($memory) ? $memory : '',
            'QUEUE_CONNECTION' => $this->get('queues.default_connection') ?: $this->get('queue.default_connection'),
        ];
    }

    /** @return array<string, string> */
    private function captcha(): array
    {
        $driver = match (true) {
            $this->isOn('captcha.recaptcha') => 'recaptcha',
            $this->isOn('captcha.altcha') => 'altcha',
            default => '',
        };
        $prefix = $driver === 'altcha' ? 'altcha' : 'captcha';
        $switches = [];

        foreach (['login', 'register', 'lost_password'] as $form) {
            $switches['CAPTCHA_ON_'.strtoupper($form)] = $this->switch("captcha.{$prefix}_on_$form");
            $this->get('captcha.'.($prefix === 'altcha' ? 'captcha' : 'altcha')."_on_$form");
        }

        if ($driver === 'recaptcha') {
            // This form was open with reCAPTCHA.
            $switches['CAPTCHA_ON_LOST_PASSWORD'] = 'false';
        }

        $key = $this->get('captcha.altcha_hmackey');

        return $driver === '' ? [] : [
            'CAPTCHA_DRIVER' => $driver,
            // The example of the template is known to everybody. Without a key, APP_KEY is used.
            'ALTCHA_KEY' => $key === 'Example key' ? '' : $key,
            ...$switches,
        ];
    }

    /**
     * Settings that can go, with the reason.
     *
     * @return array<string, string>
     */
    public function notNeeded(): array
    {
        return array_intersect_key(self::NOT_NEEDED, $this->settings);
    }

    /**
     * What a person has to look at: settings that have no equivalent, and those
     * whose meaning has changed. Never with a value, which may be a secret.
     *
     * @return array<string, string>
     */
    public function toCheck(): array
    {
        $variables = $this->variables();
        $harmless = array_filter(self::HARMLESS, fn (string $value, string $setting) => strtolower($this->settings[$setting] ?? '') === $value
            || ($value === 'off' && $this->isOff($setting)), ARRAY_FILTER_USE_BOTH);
        $left = array_diff_key($this->settings, $this->used, self::NOT_NEEDED, $harmless);

        return [
            ...array_map(fn () => 'It has no equivalent.', $left),
            ...array_filter([
                'general.base_url' => 'APP_URL has to be the address that visitors use. Version 3 also worked with another one here.',
                'general.base_url[]' => array_all($this->contextUrls, fn (string $url, string $path) => $this->hasOwnHost($url)
                    || $url === rtrim($this->get('general.base_url'), '/')."/$path")
                    ? '' : 'Only what has a host of its own can have another address than the path under APP_URL.',
                'general.allowed_hosts' => isset($variables['TRUSTED_HOSTS']) ? ''
                    : 'Only the hosts of APP_URL and JOURNAL_URLS are answered now. Name others, such as one with www, in TRUSTED_HOSTS.',
                'general.trust_x_forwarded_for' => isset($variables['TRUSTED_PROXIES'])
                    ? 'TRUSTED_PROXIES trusts every address. Better name those of your proxies.' : '',
                'database.verify' => $this->isOff('database.verify') && $variables['DB_CONNECTION'] !== 'pgsql'
                    ? 'The certificate of the database is always checked.' : '',
                'queues.job_runner' => $this->isOff('queues.job_runner') !== $this->isOff('schedule.task_runner')
                    ? 'WEB_RUNNER is one switch for jobs and scheduled tasks. With cron and a queue worker, set it to false.' : '',
                'search.index' => $this->extractors === [] ? '' : 'SEARCH_EXTRACTORS calls these programs without a shell. What followed a "|" is gone.',
                'search.driver' => isset($left['search.driver']) ? 'The search is in the database. Another search engine needs a plugin.' : '',
                'security.force_login_ssl' => isset($left['security.force_login_ssl']) ? 'FORCE_HTTPS is for all pages.' : '',
                'queues.job_runner_max_memory' => isset($this->settings['queues.job_runner_max_memory']) && ! isset($variables['WEB_RUNNER_MAX_MEMORY_PERCENT'])
                    ? 'WEB_RUNNER_MAX_MEMORY_PERCENT is a share of memory_limit.' : '',
                'queues.default_connection' => in_array($variables['QUEUE_CONNECTION'] ?? 'database', ['database', 'redis', 'sync'], true)
                    ? '' : 'Add this connection to config/queue.php.',
                'logs.log_channel' => in_array($variables['LOG_CHANNEL'] ?? 'single', ['stack', 'single', 'daily', 'syslog', 'errorlog', 'stderr', 'null'], true)
                    ? '' : 'Add this channel to config/logging.php.',
            ]),
        ];
    }

    public function toEnv(): string
    {
        return EnvFile::contents($this->variables());
    }

    private function get(string $setting): string
    {
        $this->used[$setting] = true;

        return $this->settings[$setting] ?? '';
    }

    private function isOn(string $setting): bool
    {
        return in_array(strtolower($this->get($setting)), self::ON, true);
    }

    private function isOff(string $setting): bool
    {
        return $this->get($setting) !== '' && ! $this->isOn($setting);
    }

    /** "true" or "false", or nothing if it is not set. */
    private function switch(string $setting): string
    {
        return match (true) {
            $this->get($setting) === '' => '',
            $this->isOn($setting) => 'true',
            default => 'false',
        };
    }

    /** In minutes. Parts of a day are common, 0.0833 are two hours. */
    private function days(string $setting): string
    {
        $minutes = $this->multiply($setting, 24 * 60);

        return $minutes === '0' ? '' : $minutes;
    }

    private function multiply(string $setting, float $factor): string
    {
        $value = $this->get($setting);

        return is_numeric($value) ? (string) (int) round((float) $value * $factor) : '';
    }

    private function absolute(string $path): string
    {
        return $path === '' || str_starts_with($path, '/') || preg_match('~^[A-Za-z]:[\\\\/]~', $path)
            ? $path
            : rtrim($this->oldRoot, '/')."/$path";
    }

    /**
     * Line by line, because PHP's own parser gives a meaning to characters
     * that are common in passwords.
     *
     * @return array<string, string>
     */
    private function parse(string $config): array
    {
        $settings = [];
        $section = '';

        foreach (preg_split('/\R/', $config) as $line) {
            $line = trim($line);

            if (preg_match('/^\[(\w+)\]$/', $line, $match)) {
                $section = $match[1];
            } elseif (preg_match('/^base_url\[([^\]]+)\]\s*=\s*(.*)$/', $line, $match)) {
                // "index" is the site itself.
                if ($match[1] !== 'index') {
                    $this->contextUrls[$match[1]] = rtrim($this->value($match[2]), '/');
                }
            } elseif (preg_match('/^index\[([^\]]+)\]\s*=\s*(.*)$/', $line, $match)) {
                $this->extractors[$match[1]] = preg_split('/\s+/', trim(explode('|', $this->value($match[2]))[0]));
            } elseif (preg_match('/^(\w+)\s*=\s*(.*)$/', $line, $match)) {
                $settings["$section.$match[1]"] = $this->value($match[2]);
            }
        }

        return array_filter($settings, fn (string $value) => $value !== '');
    }

    private function value(string $text): string
    {
        if (preg_match('/^"((?:[^"\\\\]|\\\\.)*)"/', $text, $match)) {
            return str_replace(['\\"', '\\\\'], ['"', '\\'], $match[1]);
        }

        if (preg_match("/^'([^']*)'/", $text, $match)) {
            return $match[1];
        }

        // What follows a semicolon after a space is a comment.
        return trim(preg_replace('/\s;.*$/', '', $text));
    }
}
