<?php

namespace Tests\Unit\Support;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pkp\Core\Support\Links;

final class LinksTest extends TestCase
{
    #[DataProvider('texts')]
    public function test_addresses_become_links(string $text, string $expected): void
    {
        $this->assertSame($expected, Links::add($text));
    }

    /** @return array<string, array{string, string}> */
    public static function texts(): array
    {
        return [
            'nothing' => ['A, B. <i>C</i>', 'A, B. <i>C</i>'],
            'end of a sentence' => ['See https://a.org/b.', 'See <a href="https://a.org/b" target="_blank">https://a.org/b</a>.'],
            'in brackets' => ['(https://a.org/b), C', '(<a href="https://a.org/b" target="_blank">https://a.org/b</a>), C'],
            'with brackets' => ['https://a.org/b_(c)', '<a href="https://a.org/b_(c)" target="_blank">https://a.org/b_(c)</a>'],
            'both' => ['(https://a.org/b_(c)).', '(<a href="https://a.org/b_(c)" target="_blank">https://a.org/b_(c)</a>).'],
            'in angle brackets' => ['&lt;https://a.org/b&gt;.', '&lt;<a href="https://a.org/b" target="_blank">https://a.org/b</a>&gt;.'],
            'in quotes' => ['&#34;https://a.org/b&#34;; C', '&#34;<a href="https://a.org/b" target="_blank">https://a.org/b</a>&#34;; C'],
            'a DOI with angle brackets' => ['10.1002/a55:1&lt;1::AID&gt;3.0;', '<a href="https://doi.org/10.1002/a55:1&lt;1::AID&gt;3.0" target="_blank">10.1002/a55:1&lt;1::AID&gt;3.0</a>;'],
            'a query' => ['https://a.org/?a=1&amp;b=2', '<a href="https://a.org/?a=1&amp;b=2" target="_blank">https://a.org/?a=1&amp;b=2</a>'],
            'a DOI' => ['doi:10.1234/x.5.', 'doi:<a href="https://doi.org/10.1234/x.5" target="_blank">10.1234/x.5</a>.'],
            'a DOI as address' => ['https://doi.org/10.1234/x', '<a href="https://doi.org/10.1234/x" target="_blank">https://doi.org/10.1234/x</a>'],
            'a link already' => ['<a href="https://a.org">https://a.org</a>', '<a href="https://a.org">https://a.org</a>'],
            'before a tag' => ['https://a.org/b<br>c', '<a href="https://a.org/b" target="_blank">https://a.org/b</a><br>c'],
            'letters of all scripts' => ['Ž https://a.org/ž, é', 'Ž <a href="https://a.org/ž" target="_blank">https://a.org/ž</a>, é'],
        ];
    }
}
