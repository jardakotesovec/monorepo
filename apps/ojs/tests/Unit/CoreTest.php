<?php

namespace Tests\Unit;

use Pkp\Core\Package;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

final class CoreTest extends TestCase
{
    /** The core tells its applications what they can add. It never asks which one it is in. */
    public function test_the_core_does_not_know_the_applications(): void
    {
        $found = [];
        foreach (Finder::create()->files()->in(Package::path(''))->name(['*.php', '*.blade.php'])->notPath('vendor') as $file) {
            foreach (preg_grep('/^\s*use App\\\\|[ (,\\[]\\\\App\\\\|config\(\'core\.name\'\) ===/', file($file->getPathname())) as $line) {
                $found[] = "{$file->getRelativePathname()}: ".trim($line);
            }
        }

        $this->assertSame([], $found);
    }
}
