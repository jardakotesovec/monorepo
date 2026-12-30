<?php

namespace Tests\Feature;

use Pkp\Core\Models\Publication;
use Pkp\Core\Support\Html;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class HtmlTest extends TestCase
{
    use RefreshDatabase;

    public function test_rich_text_keeps_the_allowed_elements_only(): void
    {
        $this->assertSame(
            '<p>Text <a href="https://example.org">link</a> and words</p>',
            Html::clean('<p onclick="x()">Text <a href="https://example.org" style="x">link</a> and <span>words</span></p><script>alert(1)</script>'),
        );
        $this->assertSame('Turbidity  for shallow seas', Html::clean('Turbidity <methods> for shallow seas'));
        $this->assertSame('One two', Html::clean('One <svg><a href="x">t</a></svg><iframe srcdoc="<b>x</b>">y</iframe><marquee onstart="x()">two</marquee>'));
        $this->assertStringNotContainsString('javascript', Html::clean('<a href="javascript:alert(1)">x</a>'));
    }

    public function test_a_title_has_simple_formatting_only(): void
    {
        $this->assertSame('On <i>E. coli</i> &amp; more', Html::inline('<p>On <i>E. coli</i> &amp; more</p>'));
    }

    public function test_plain_text(): void
    {
        $this->assertSame("One & two\n• three", Html::text('<p>One &amp; two</p><ul><li>three</li></ul>'));
        $this->assertSame('Less salt (P<0.01), 1 < 2', Html::text('Less <em>salt</em> (P<0.01), 1 < 2'));
    }

    public function test_an_address_in_angle_brackets_is_no_element(): void
    {
        foreach (['https://example.org/tides', 'www.example.org', 'doi:10.1/x', 'ada@example.org'] as $address) {
            $text = "See <$address>. <i>B</i>";

            $this->assertSame("See <$address>. B", Html::text($text));
            $this->assertStringEndsWith('. <i>B</i>', Html::clean($text));
            $this->assertSame("See <$address>. B", Html::text(Html::clean($text)));
        }

        $this->assertStringNotContainsString('<', Html::clean('<https://a.org <script>alert(1)</script>'));
        $this->assertSame('<p>y</p>', Html::clean('<p title="<https://a.org>" onclick="x()">y</p>'));
    }

    public function test_fields_are_cleaned_when_they_are_written(): void
    {
        $publication = Publication::factory()->create(['title' => ['en' => '<script>x</script>Title <b>one</b>']]);

        $this->assertSame('Title <b>one</b>', $publication->fresh()->title->in('en'));
    }
}
