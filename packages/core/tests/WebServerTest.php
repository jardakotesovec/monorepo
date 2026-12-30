<?php

namespace Pkp\Core\Tests;

use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Captcha\Altcha;
use Pkp\Core\Testing\TestCase;

final class WebServerTest extends TestCase
{
    /** They can lie in public/ itself. */
    public function test_requests_for_uploads_go_to_the_application(): void
    {
        $directory = ApplicationDefinition::current()->context()->directory;

        $this->assertStringContainsString("RewriteRule ^($directory|site)(/|$) index.php [L]", (string) file_get_contents(public_path('.htaccess')));
    }

    /** Without it nobody can sign in where this is switched on. */
    public function test_the_script_against_programs_is_there(): void
    {
        $widget = $this->app->make(Altcha::class, ['key' => 'secret', 'difficulty' => 1])->widget()->render();
        $this->assertSame(1, preg_match('#<script src="http://localhost/([^"]+)"#', $widget, $script));

        $this->assertFileExists(public_path($script[1]));
    }
}
