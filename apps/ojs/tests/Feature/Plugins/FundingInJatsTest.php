<?php

namespace Tests\Feature\Plugins;

use App\Jats\JatsArticle;
use Pkp\Core\Support\CurrentContext;
use Tests\Feature\Site\PageTestCase;

/** What the example of docs/refactor/plugins.md has only for articles. The rest is tried in its own directory. */
final class FundingInJatsTest extends PageTestCase
{
    public function test_the_jats_xml_has_the_field(): void
    {
        $this->enablePlugin('funding', $this->journal);
        $article = $this->article(['funder_role' => ['en' => 'They counted the quokkas.']]);

        $this->assertStringContainsString(
            '<funding-statement>They counted the quokkas.</funding-statement>',
            app(CurrentContext::class)->run($this->journal, fn () => app(JatsArticle::class)->of($article->fresh())),
        );
    }
}
