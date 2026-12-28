<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class EnvironmentExampleTest extends TestCase
{
    public function test_every_variable_of_the_configuration_is_explained(): void
    {
        $root = dirname(__DIR__, 2);
        preg_match_all("/\\benv\\(\\s*'([A-Z0-9_]+)'/", implode('', array_map(file_get_contents(...), glob("$root/config/*.php"))), $read);
        preg_match_all('/^(?:# )?([A-Z0-9_]+)=/m', file_get_contents("$root/.env.example"), $explained);

        $this->assertEqualsCanonicalizing(array_values(array_unique($read[1])), $explained[1]);
    }
}
