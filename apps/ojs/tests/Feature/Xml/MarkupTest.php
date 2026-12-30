<?php

namespace Tests\Feature\Xml;

use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Xml\Markup;
use Pkp\Core\Xml\XmlBuilder;
use Tests\TestCase;

final class MarkupTest extends TestCase
{
    #[DataProvider('titles')]
    public function test_a_title_is_one_line(string $html, string $expected): void
    {
        $xml = new XmlBuilder;
        $xml->group('x', [], fn () => Markup::of($html)->writeInline($xml, 'title'));

        $this->assertStringContainsString($expected === '' ? '<x/>' : "  <title>$expected</title>\n", $xml->toString());
    }

    #[DataProvider('abstracts')]
    public function test_an_abstract_keeps_its_paragraphs_and_lists(string $html, string $expected): void
    {
        $xml = new XmlBuilder;
        $xml->group('x', [], fn () => Markup::of($html)->writeJats($xml));

        // The line breaks are between elements, never in a text.
        $this->assertStringContainsString($expected === '' ? '<x/>' : "<x>$expected</x>", preg_replace('/\n */', '', $xml->toString()));
    }

    public function test_formats_can_have_other_names(): void
    {
        $xml = new XmlBuilder;
        Markup::of('<em>a</em><i>b</i> <strong>c</strong>')->writeInline($xml, 'title', ['em' => 'i', 'strong' => 'b']);

        $this->assertStringContainsString('<title><i>ab</i> <b>c</b></title>', $xml->toString());
    }

    /** @return array<string, array{string, string}> */
    public static function titles(): array
    {
        return [
            'ampersand saved by the title box' => ['rocks &amp; sand', 'rocks &amp; sand'],
            'bare ampersand of an older title' => ['Hansen & Pinto: Reason Reclaimed', 'Hansen &amp; Pinto: Reason Reclaimed'],
            'italic word' => ['trees &amp; <i>shrubs</i>', 'trees &amp; <i>shrubs</i>'],
            'typed angle brackets stay text' => ['a &lt;b&gt; c', 'a &lt;b&gt; c'],
            'only face markup' => ['<i>a<b>b</b></i><b>c</b>', '<i>a<b>b</b></i><b>c</b>'],
            'strong and em are kept' => ['<strong>x</strong><em>y</em>', '<strong>x</strong><em>y</em>'],
            'all supported face markup is kept' => ['<b>1</b><i>2</i><u>3</u><sup>4</sup><sub>5</sub>', '<b>1</b><i>2</i><u>3</u><sup>4</sup><sub>5</sub>'],
            'line break becomes a space' => ['first<br>second<br />third', 'first second third'],
            'bare less-than sign of an older title' => ['p<0.05 in 10 trials', 'p&lt;0.05 in 10 trials'],
            'script content is removed' => ['safe<script>alert(1)</script> text', 'safe text'],
            'other tags are dropped and the text kept' => ['<span>a</span> <a href="https://example.org">b</a>', 'a b'],
            'prefix with an apostrophe' => ['L&#039; title', 'L\' title'],
            'paragraphs are separated by a space' => ["<p>First.</p>\n<p>Second <b>bold</b>.</p>", 'First. Second <b>bold</b>.'],
            'list items are separated by a semicolon' => ["<p>Aims:</p>\n<ul>\n<li>b</li>\n<li><i>c</i></li>\n</ul>\n<p>End.</p>", 'Aims: b; <i>c</i> End.'],
            'blocks not in allowed_html are removed by it, their text kept' => ['<h2>A</h2><div>B</div>', 'AB'],
            'blocks not in allowed_html with whitespace between' => ["<h2>A</h2>\n<div>B</div>", 'A B'],
            'empty paragraph between paragraphs' => ["<p>a</p>\n<p>&nbsp;</p>\n<p>b</p>", 'a b'],
            'non-breaking space next to a space' => ['a <b>&nbsp;x</b>', 'a <b>x</b>'],
            'pasted markup loses its attributes' => ['<p class="MsoNormal"><span style="font-family: Calibri">x <i style="color: red">y</i></span></p>', 'x <i>y</i>'],
            'spaces are collapsed and trimmed' => [" <p> a  \n b </p> ", 'a b'],
            'space inside face markup is kept' => ['a<i> b </i>c', 'a<i> b </i>c'],
            'non-breaking space becomes a space' => ['10&nbsp;kg', '10 kg'],
            'non-breaking spaces at the ends are trimmed' => ['<p>&nbsp;</p><p>a</p><p>&nbsp;</p>', 'a'],
            'only empty markup' => ['<p> </p><p><b></b></p><p>&nbsp;</p>', ''],
            'empty' => ['', ''],
        ];
    }

    /** @return array<string, array{string, string}> */
    public static function abstracts(): array
    {
        return [
            'paragraphs' => ['<p>First.</p><p>Second.</p>', '<jats:p>First.</jats:p><jats:p>Second.</jats:p>'],
            'whitespace between and in paragraphs' => ["<p>First.</p>\n<p>\n Second  part. </p>\n", '<jats:p>First.</jats:p><jats:p>Second part.</jats:p>'],
            'plain text' => ['Only text.', '<jats:p>Only text.</jats:p>'],
            'line break starts a paragraph' => ['<p>first<br>second</p>', '<jats:p>first</jats:p><jats:p>second</jats:p>'],
            'formatting' => [
                '<p><i>1</i><em>2</em><b>3</b><strong>4</strong><u>5</u>H<sub>2</sub>O m<sup>2</sup></p>',
                '<jats:p><jats:italic>12</jats:italic><jats:bold>34</jats:bold><jats:underline>5</jats:underline>H<jats:sub>2</jats:sub>O m<jats:sup>2</jats:sup></jats:p>',
            ],
            'nested formatting' => ['<b>a <i>b</i> c</b>', '<jats:p><jats:bold>a <jats:italic>b</jats:italic> c</jats:bold></jats:p>'],
            'formatting across a line break' => ['<i>a<br>b</i>', '<jats:p><jats:italic>a</jats:italic></jats:p><jats:p><jats:italic>b</jats:italic></jats:p>'],
            'pasted markup loses its attributes and other tags' => [
                '<p class="MsoNormal" style="margin: 0"><span style="font-family: Calibri">Text with <i style="color: red">style</i>.</span></p>',
                '<jats:p>Text with <jats:italic>style</jats:italic>.</jats:p>',
            ],
            'link text is kept' => ['<p>See <a href="https://example.org">here</a>.</p>', '<jats:p>See here.</jats:p>'],
            'bullet list in a paragraph' => [
                "<p>Aims:</p>\n<ul>\n<li>one</li>\n<li><i>two</i></li>\n</ul>\n<p>End.</p>",
                '<jats:p>Aims:</jats:p><jats:p><jats:list list-type="bullet"><jats:list-item><jats:p>one</jats:p></jats:list-item><jats:list-item><jats:p><jats:italic>two</jats:italic></jats:p></jats:list-item></jats:list></jats:p><jats:p>End.</jats:p>',
            ],
            'ordered list' => ['<ol><li>a</li></ol>', '<jats:p><jats:list list-type="order"><jats:list-item><jats:p>a</jats:p></jats:list-item></jats:list></jats:p>'],
            'nested list follows the item text' => [
                '<ul><li>parent<ol><li>child</li></ol></li></ul>',
                '<jats:p><jats:list list-type="bullet"><jats:list-item><jats:p>parent</jats:p><jats:list list-type="order"><jats:list-item><jats:p>child</jats:p></jats:list-item></jats:list></jats:list-item></jats:list></jats:p>',
            ],
            'nested list outside an item is moved into the item before it' => [
                '<ul><li>a</li><ul><li>b</li></ul></ul>',
                '<jats:p><jats:list list-type="bullet"><jats:list-item><jats:p>a</jats:p><jats:list list-type="bullet"><jats:list-item><jats:p>b</jats:p></jats:list-item></jats:list></jats:list-item></jats:list></jats:p>',
            ],
            'wrongly nested tags are repaired' => ['<b><i>x</b> y</i>', '<jats:p><jats:bold><jats:italic>x</jats:italic></jats:bold> y</jats:p>'],
            'item with paragraphs and a line break' => [
                '<ul><li><p>a</p><p>b<br>c</p></li></ul>',
                '<jats:p><jats:list list-type="bullet"><jats:list-item><jats:p>a</jats:p><jats:p>b</jats:p><jats:p>c</jats:p></jats:list-item></jats:list></jats:p>',
            ],
            'empty items and lists are dropped' => ['<ul><li> </li></ul><p>a</p><ol><li>&nbsp;</li><li>b</li></ol>', '<jats:p>a</jats:p><jats:p><jats:list list-type="order"><jats:list-item><jats:p>b</jats:p></jats:list-item></jats:list></jats:p>'],
            'blocks not in allowed_html are removed by it, their text kept' => ['<h2>Methods</h2><div>We did.</div>', '<jats:p>MethodsWe did.</jats:p>'],
            'blocks not in allowed_html with whitespace between' => ["<h2>Methods</h2>\n<div>We did.</div>", '<jats:p>Methods We did.</jats:p>'],
            'empty paragraphs are skipped' => ["<p>a</p>\n<p>&nbsp;</p>\n<p></p><p>b</p>", '<jats:p>a</jats:p><jats:p>b</jats:p>'],
            'non-breaking space becomes a space' => ['10&nbsp;kg', '<jats:p>10 kg</jats:p>'],
            'ampersand is escaped once' => ['<p>rocks &amp; sand</p>', '<jats:p>rocks &amp; sand</jats:p>'],
            'bare ampersand' => ['Hansen & Pinto', '<jats:p>Hansen &amp; Pinto</jats:p>'],
            'typed angle brackets stay text' => ['<p>a &lt;b&gt; c</p>', '<jats:p>a &lt;b&gt; c</jats:p>'],
            'bare less-than sign' => ['p<0.05 in 10 trials', '<jats:p>p&lt;0.05 in 10 trials</jats:p>'],
            'script content is removed' => ['<p>safe<script>alert(1)</script> text</p>', '<jats:p>safe text</jats:p>'],
            'non-ASCII text' => ['<p>Müller – ½ µm</p>', '<jats:p>Müller – ½ µm</jats:p>'],
            'empty' => ['', ''],
            'only empty markup' => ['<p> </p><p>&nbsp;</p>', ''],
        ];
    }
}
