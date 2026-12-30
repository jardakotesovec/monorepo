<?php

namespace Tests\Feature\Api;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Pkp\Core\OpenApi\Document;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** What the description of the API says of articles. That it is complete is in ApiDocumentTest of the core. */
final class DocumentTest extends TestCase
{
    use RefreshDatabase;

    /** By itself, because Scramble keeps what it has read about the code. */
    #[RunInSeparateProcess]
    public function test_fields_come_from_their_definitions(): void
    {
        $this->createSite();
        ini_set('memory_limit', '1G');
        $schemas = app(Document::class)->make()['components']['schemas'];

        $section = $schemas['SaveSectionRequest'];
        $this->assertSame(['title', 'abbreviation'], $section['required']);
        $this->assertEquals(['type' => 'string', 'maxLength' => 255], $section['properties']['title']['additionalProperties']);
        $this->assertArrayNotHasKey('required', $schemas['SaveSectionRequestPatch']);
        $this->assertSame('integer', $schemas['ArticleVersionResource']['properties']['id']['type']);
        $this->assertSame(['queued', 'published', 'declined', 'scheduled'], $schemas['ArticleVersionResource']['properties']['status']['enum']);
        $this->assertSame(['type' => 'string'], $schemas['ArticleVersionResource']['properties']['abstract']['additionalProperties']);
        $this->assertSame('boolean', $schemas['ArticleVersionResource']['properties']['can']['properties']['publish']['type']);
        // What an application adds to something of the core.
        $this->assertArrayHasKey('copyrightYearBasis', $schemas['ArticleVersionResource']['properties']['defaultRights']['properties']);
        $this->assertArrayHasKey('galleyPublisherId', $schemas['ArticleVersionResource']['properties']['requirements']['properties']);
        $this->assertArrayHasKey('pages', $schemas['UpdateArticleRequestPatch']['properties']);
    }
}
