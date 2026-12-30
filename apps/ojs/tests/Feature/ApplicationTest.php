<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Pkp\Core\Testing\ChecksApplication;
use Symfony\Component\Finder\SplFileInfo;
use Tests\TestCase;

/** What every application on the core has to show, see ChecksApplication. */
final class ApplicationTest extends TestCase
{
    use ChecksApplication;

    protected function chosenBeforePublishing(): array
    {
        return ['issueAssignment' => 'noIssue'];
    }

    /** Whoever calls the action of the core itself puts an article online without its issue, and nothing fails. */
    public function test_articles_are_published_with_their_issue(): void
    {
        $uses = array_filter(File::allFiles(app_path()), fn (SplFileInfo $file) => str_contains($file->getContents(), 'Publications\\PublishPublication;'));

        $this->assertEqualsCanonicalizing(
            ['Actions/Publications/PublishArticle.php', 'Actions/Issues/PublishIssue.php'],
            array_values(array_map(fn (SplFileInfo $file) => $file->getRelativePathname(), $uses)),
        );
    }
}
