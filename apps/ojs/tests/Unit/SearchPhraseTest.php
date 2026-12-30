<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Pkp\Core\Support\SearchPhrase;

final class SearchPhraseTest extends TestCase
{
    public function test_a_phrase_is_a_list_of_words(): void
    {
        $this->assertSame(['moss', 'and', "lichens\u{301}"], SearchPhrase::words("  moss\u{a0}and \n lichens\u{301} "));
        $this->assertSame([], SearchPhrase::words(null));
        $this->assertSame([], SearchPhrase::words('  '));
    }

    public function test_signs_with_a_meaning_for_the_database_are_ordinary_ones(): void
    {
        $this->assertSame('%100\\%%', SearchPhrase::containing('100%'));
        $this->assertSame('a\\_b\\\\%', SearchPhrase::startingWith('a_b\\'));
    }

    public function test_a_number_fits_into_a_column(): void
    {
        $this->assertTrue(SearchPhrase::isNumber('12'));
        $this->assertFalse(SearchPhrase::isNumber('12a'));
        $this->assertFalse(SearchPhrase::isNumber('99999999999'));
    }
}
