<?php

namespace Tests\Unit\Localization;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Pkp\Core\Localization\Languages;

final class LanguageNameTest extends TestCase
{
    #[TestWith(['fr_CA', 'French (Canada)'])]
    #[TestWith(['an', 'Aragonese'])]
    #[TestWith(['cnr', 'Montenegrin'])]
    #[TestWith(['rue', 'Rusyn'])]
    #[TestWith(['sid', 'Sidamo'])]
    #[TestWith(['zzz', 'zzz'])]
    public function test_every_language_has_a_name(string $code, string $expected): void
    {
        $this->assertSame($expected, Languages::name($code, 'en'));
    }

    public function test_the_name_in_the_language_itself(): void
    {
        $this->assertSame('Français (Canada)', Languages::name('fr_CA'));
        $this->assertSame('Montenegrin', Languages::name('cnr'));
    }
}
