<?php

namespace Pkp\Core\Tests\Upgrade;

use Dotenv\Dotenv;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pkp\Core\Upgrade\ConfigConverter;

final class ConfigConverterTest extends TestCase
{
    private function converter(string $config): ConfigConverter
    {
        return new ConfigConverter($config, '/var/www/ojs');
    }

    public function test_settings_get_their_new_names(): void
    {
        $variables = $this->converter(<<<'INI'
            ; <?php exit; // DO NOT DELETE ?>
            [general]
            app_key = "base64:abc="
            base_url = "https://example.org/ojs/"
            base_url[index] = https://example.org/ojs
            base_url[physics] = https://physics.example.org
            session_lifetime = 7
            [database]
            driver = postgres9
            name = ojs   ; the database
            [files]
            files_dir = files
            [email]
            default = smtp
            smtp_auth = ssl
            INI)->variables();

        $this->assertSame('base64:abc=', $variables['APP_KEY']);
        $this->assertSame('https://example.org/ojs', $variables['APP_URL']);
        $this->assertSame('{"physics":"https://physics.example.org"}', $variables['JOURNAL_URLS']);
        $this->assertSame('10080', $variables['SESSION_LIFETIME']);
        $this->assertSame('pgsql', $variables['DB_CONNECTION']);
        $this->assertSame('ojs', $variables['DB_DATABASE']);
        $this->assertSame('/var/www/ojs/files', $variables['FILES_DIR']);
        $this->assertSame('/var/www/ojs/public', $variables['PUBLIC_FILES_DIR']);
        $this->assertSame('smtps', $variables['MAIL_SCHEME']);
        $this->assertArrayNotHasKey('DB_PORT', $variables);
    }

    public function test_versions_before_35_had_no_key_and_other_names_for_languages(): void
    {
        $converter = $this->converter("[i18n]\nlocale = en_US\nclient_charset = utf-8\n[email]\ntime_between_emails = 3600");

        $this->assertStringStartsWith('base64:', $converter->variables()['APP_KEY']);
        $this->assertSame($converter->variables()['APP_KEY'], Dotenv::parse($converter->toEnv())['APP_KEY']);
        $this->assertSame('en', $converter->variables()['APP_LOCALE']);
        $this->assertSame(['i18n.client_charset', 'email.time_between_emails'], array_keys($converter->notNeeded()));
        $this->assertSame('fr_CA', $this->converter("[i18n]\nlocale = fr_CA")->variables()['APP_LOCALE']);
    }

    public function test_what_was_written_in_another_way_before_34(): void
    {
        $converter = $this->converter(<<<'INI'
            [general]
            time_zone = "Port of Spain"
            date_format_short = "%Y-%m-%d"
            date_format_long = "%d de %B"
            datetime_format_long = "%B %e, %Y - %I:%M %p"
            [cache]
            object_cache = none
            [email]
            smtp = On
            INI);
        $variables = $converter->variables();

        $this->assertSame(['America/Port_of_Spain', 'Y-m-d', 'F j, Y - h:i A', 'smtp'], [
            $variables['APP_TIMEZONE'], $variables['DATE_FORMAT_SHORT'], $variables['DATETIME_FORMAT_LONG'], $variables['MAIL_MAILER'],
        ]);
        $this->assertSame('d \d\e F', $variables['DATE_FORMAT_LONG']);
        $this->assertSame(['general.base_url', 'general.allowed_hosts'], array_keys($converter->toCheck()));

        $later = $this->converter("[general]\ntime_zone = America/Vancouver\ndate_format_short = d.m.Y\n[email]\ndefault = sendmail\nsmtp = On")->variables();
        $this->assertSame(['America/Vancouver', 'd.m.Y', 'sendmail'], [$later['APP_TIMEZONE'], $later['DATE_FORMAT_SHORT'], $later['MAIL_MAILER']]);
    }

    /** @return iterable<array{string, string}> */
    public static function passwords(): iterable
    {
        yield 'plain' => ['secret', 'secret'];
        yield 'special characters' => ['"p$a#s{s}!^&;w=d"', 'p$a#s{s}!^&;w=d'];
        yield 'not quoted' => ['p$a#s;s', 'p$a#s;s'];
        yield 'single quotes' => ["'a \"b\" c'", 'a "b" c'];
        yield 'escaped' => ['"a\\"b\\\\c"', 'a"b\\c'];
        yield 'like a variable' => ['"${HOME}"', '${HOME}'];
    }

    #[DataProvider('passwords')]
    public function test_a_password_arrives_unchanged(string $written, string $password): void
    {
        $env = $this->converter("[database]\npassword = $written\n")->toEnv();

        $this->assertSame($password, Dotenv::parse($env)['DB_PASSWORD']);
    }

    public function test_switches_are_converted_only_if_they_are_set(): void
    {
        $variables = $this->converter("[general]\nsandbox = Off\nenable_beacon = on\n[oai]\noai = No\n[security]\nforce_ssl = On")->variables();

        $this->assertSame(['false', 'true', 'false', 'true', 'true'], [
            $variables['SANDBOX'], $variables['IDENTIFY_FOR_UPDATES'], $variables['OAI_ENABLED'], $variables['FORCE_HTTPS'], $variables['SESSION_SECURE_COOKIE'],
        ]);
        $this->assertArrayNotHasKey('CHECK_FOR_UPDATES', $variables);
    }

    public function test_times_are_converted_with_their_unit(): void
    {
        $variables = $this->converter("[general]\nsession_lifetime = 0.0833\n[security]\nreset_seconds = 7200\npassword_timeout = 30\nremember_me_lifetime = 30")->variables();

        $this->assertSame('120', $variables['SESSION_LIFETIME']);
        $this->assertSame('120', $variables['AUTH_PASSWORD_RESET_MINUTES']);
        $this->assertSame('1800', $variables['AUTH_PASSWORD_TIMEOUT']);
        $this->assertSame('43200', $variables['AUTH_REMEMBER_MINUTES']);
        $this->assertSame('0', $this->converter("[security]\npassword_timeout = 0")->variables()['AUTH_PASSWORD_TIMEOUT']);
    }

    public function test_the_connection_uses_the_collation_of_the_tables(): void
    {
        $mysql = $this->converter("[database]\ndriver = mysqli\nsecure = On\ncapath = /etc/ca.pem\n[i18n]\nconnection_charset = utf8")->variables();
        $this->assertSame(['utf8', 'utf8_general_ci', '/etc/ca.pem'], [$mysql['DB_CHARSET'], $mysql['DB_COLLATION'], $mysql['MYSQL_ATTR_SSL_CA']]);

        $postgres = $this->converter("[database]\ndriver = postgres9\nsecure = On\ncapath = /etc/ca.pem\n[i18n]\nconnection_charset = utf8")->variables();
        $this->assertSame(['/etc/ca.pem', 'verify-full'], [$postgres['DB_SSLROOTCERT'], $postgres['DB_SSLMODE']]);
        $this->assertArrayNotHasKey('DB_COLLATION', $postgres);
    }

    public function test_hosts_and_proxies_are_converted(): void
    {
        $converter = $this->converter("[general]\nallowed_hosts = '[\"a.org\", \"www.a.org\"]'\ntrust_x_forwarded_for = On");

        $this->assertSame('a.org,www.a.org', $converter->variables()['TRUSTED_HOSTS']);
        $this->assertSame('*', $converter->variables()['TRUSTED_PROXIES']);
        $this->assertArrayNotHasKey('general.allowed_hosts', $converter->toCheck());
        $this->assertArrayHasKey('general.trust_x_forwarded_for', $converter->toCheck());
        $this->assertArrayHasKey('general.allowed_hosts', $this->converter('')->toCheck());
    }

    public function test_nothing_leaves_a_sandbox(): void
    {
        $this->assertSame('log', $this->converter("[general]\nsandbox = On\n[email]\ndefault = smtp")->variables()['MAIL_MAILER']);
    }

    public function test_the_rules_for_the_sender_are_converted(): void
    {
        $address = "[email]\ndefault_envelope_sender = bounces@example.org\n";
        $rules = fn (string $config) => array_intersect_key(
            $this->converter($address.$config)->variables(),
            array_flip(['MAIL_ENVELOPE_SENDER', 'MAIL_JOURNAL_ENVELOPE_SENDER', 'MAIL_FROM_ENVELOPE_SENDER']),
        );
        $filled = fn (string $config) => array_filter($rules($config), fn (string $value) => $value !== '');

        $this->assertSame([], $filled(''));
        $this->assertSame(['MAIL_ENVELOPE_SENDER' => 'bounces@example.org', 'MAIL_JOURNAL_ENVELOPE_SENDER' => 'true'], $filled('allow_envelope_sender = On'));
        $this->assertSame(
            ['MAIL_ENVELOPE_SENDER' => 'bounces@example.org', 'MAIL_FROM_ENVELOPE_SENDER' => 'true'],
            $filled("allow_envelope_sender = On\nforce_default_envelope_sender = On\nforce_dmarc_compliant_from = On"),
        );
    }

    public function test_the_web_runner_is_off_only_if_both_runners_were(): void
    {
        $this->assertSame('false', $this->converter("[queues]\njob_runner = Off\n[schedule]\ntask_runner = Off")->variables()['WEB_RUNNER']);

        $converter = $this->converter("[queues]\njob_runner = Off");
        $this->assertArrayNotHasKey('WEB_RUNNER', $converter->variables());
        $this->assertArrayHasKey('queues.job_runner', $converter->toCheck());
    }

    public function test_limits_and_connections_that_mean_something_else_are_to_check(): void
    {
        $this->assertSame('70', $this->converter("[queues]\njob_runner_max_memory = 70%")->variables()['WEB_RUNNER_MAX_MEMORY_PERCENT']);

        $converter = $this->converter("[queues]\ndefault_connection = sqs\njob_runner_max_memory = 128M");
        $this->assertArrayNotHasKey('WEB_RUNNER_MAX_MEMORY_PERCENT', $converter->variables());
        $this->assertSame(['queues.default_connection', 'queues.job_runner_max_memory'], array_values(array_intersect(
            ['queues.default_connection', 'queues.job_runner_max_memory'], array_keys($converter->toCheck()),
        )));
    }

    public function test_only_a_host_of_its_own_is_the_address_of_a_journal(): void
    {
        $converter = $this->converter("[general]\nbase_url = https://example.org\nbase_url[physics] = https://physics.org\nbase_url[history] = https://example.org/history");
        $this->assertSame('{"physics":"https://physics.org"}', $converter->variables()['JOURNAL_URLS']);
        $this->assertArrayNotHasKey('general.base_url[]', $converter->toCheck());

        $converter = $this->converter("[general]\nbase_url = https://example.org/ojs\nbase_url[history] = https://example.org/history");
        $this->assertArrayNotHasKey('JOURNAL_URLS', $converter->variables());
        $this->assertArrayHasKey('general.base_url[]', $converter->toCheck());
    }

    public function test_programs_that_read_files_are_kept(): void
    {
        $converter = $this->converter(<<<'CONFIG'
            [search]
            index[application/pdf] = "/usr/bin/pdftotext -enc UTF-8 -nopgbrk %s - | /usr/bin/tr '[:cntrl:]' ' '"
            CONFIG);

        $this->assertSame(
            ['application/pdf' => ['/usr/bin/pdftotext', '-enc', 'UTF-8', '-nopgbrk', '%s', '-']],
            json_decode(Dotenv::parse($converter->toEnv())['SEARCH_EXTRACTORS'], true),
        );
        $this->assertArrayHasKey('search.index', $converter->toCheck());
    }

    public function test_the_captcha_is_converted(): void
    {
        $variables = $this->converter("[captcha]\naltcha = on\naltcha_hmackey = 'Example key'\naltcha_on_login = off\ncaptcha_on_login = on")->variables();

        $this->assertSame(['altcha', 'false'], [$variables['CAPTCHA_DRIVER'], $variables['CAPTCHA_ON_LOGIN']]);
        $this->assertArrayNotHasKey('ALTCHA_KEY', $variables, 'Everybody knows the key of the example.');
        $this->assertArrayNotHasKey('CAPTCHA_DRIVER', $this->converter("[captcha]\nrecaptcha = off")->variables());

        $variables = $this->converter("[captcha]\nrecaptcha = on\nrecaptcha_public_key = abc\ncaptcha_on_login = on")->variables();
        $this->assertSame(['recaptcha', 'abc', 'true', 'false'], [
            $variables['CAPTCHA_DRIVER'], $variables['RECAPTCHA_SITE_KEY'], $variables['CAPTCHA_ON_LOGIN'], $variables['CAPTCHA_ON_LOST_PASSWORD'],
        ]);
    }

    public function test_what_is_not_needed_is_told_apart_from_what_to_check(): void
    {
        $converter = $this->converter("[database]\nname = ojs\n[cache]\nweb_cache = On\n[files]\numask = 0022\n[search]\nopensearch_password = very-secret\nempty =\n[unknown]\nthing = very-secret");

        $this->assertSame(['cache.web_cache'], array_keys($converter->notNeeded()));
        $this->assertSame(
            ['search.opensearch_password', 'unknown.thing', 'general.base_url', 'general.allowed_hosts'],
            array_keys($converter->toCheck()),
        );
        $this->assertStringNotContainsString('very-secret', json_encode([$converter->toCheck(), $converter->notNeeded()]));
    }

    public function test_the_template_leaves_little_to_check(): void
    {
        $converter = $this->converter(file_get_contents(__DIR__.'/config-3.6.inc.php'));

        $this->assertSame(['general.base_url', 'general.allowed_hosts'], array_keys($converter->toCheck()));
    }

    public function test_every_variable_is_read_by_the_configuration(): void
    {
        preg_match_all("/(?:=> |\\[|, |\\()'([A-Z][A-Z0-9]*(?:_[A-Z0-9]+)+)'/", file_get_contents(__DIR__.'/../../src/Upgrade/ConfigConverter.php'), $written);
        $directories = [Application::inferBasePath().'/config', __DIR__.'/../../config', Application::inferBasePath().'/vendor/laravel/framework/config'];
        $read = implode('', array_map(file_get_contents(...), array_merge(...array_map(fn (string $directory) => glob("$directory/*.php"), $directories))));

        foreach (array_unique($written[1]) as $variable) {
            if ($variable !== 'CAPTCHA_ON_') {
                $this->assertStringContainsString("'$variable'", $read, "Nothing reads $variable.");
            }
        }
    }
}
