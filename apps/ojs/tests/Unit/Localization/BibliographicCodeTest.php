<?php

namespace Tests\Unit\Localization;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Pkp\Core\Localization\Languages;

final class BibliographicCodeTest extends TestCase
{
    #[TestWith(['en', 'eng'])]
    #[TestWith(['fr_CA', 'fre'])]
    #[TestWith(['de', 'ger'])]
    #[TestWith(['sr@latin', 'srp'])]
    #[TestWith(['ckb', 'ckb'])]
    #[TestWith(['qq', null])]
    #[TestWith(['', null])]
    public function test_the_code_of_a_library_catalogue(string $code, ?string $expected): void
    {
        $this->assertSame($expected, Languages::toBibliographic($code));
    }
}
