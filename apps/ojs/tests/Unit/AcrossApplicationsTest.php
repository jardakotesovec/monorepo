<?php

namespace Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\SplFileInfo;

/** What is only true as long as the applications are in one repository. None of them has to take this along when it leaves. */
final class AcrossApplicationsTest extends TestCase
{
    /** Payments and the page of an article are only in journals. A press has no first section, and a server tells nobody to wait for an approval. */
    private const array NOT_USED = [
        'omp' => ['article.download', 'payment.type.publication.required', 'section.default.abbrev', 'section.default.policy', 'section.default.title'],
        'ops' => ['article.download', 'payment.type.publication.required', 'notification.type.approveSubmission'],
    ];

    /**
     * A text that was left with OJS, although the core names it: the others would show its key. ChecksApplication finds only
     * what stands in __() itself.
     */
    public function test_texts_that_the_core_names_are_in_every_application(): void
    {
        $root = dirname(__DIR__, 4);
        $keys = fn (string $directory) => array_merge(...array_map(
            fn (string $file) => preg_match_all('/^msgid "(.+)"$/m', (string) file_get_contents($file), $found) ? $found[1] : [],
            glob("$root/$directory/en/*.po") ?: [],
        ));
        $named = collect(new Filesystem()->allFiles("$root/packages/core/src"))
            ->flatMap(fn (SplFileInfo $file) => preg_match_all("/'([a-z][\w-]*(?:\.[\w-]+)+)'/i", $file->getContents(), $found) ? $found[1] : [])
            ->unique()->intersect($keys('apps/ojs/lang'));

        foreach (self::NOT_USED as $application => $notUsed) {
            $missing = $named->diff([...$keys('packages/core/lang'), ...$keys("apps/$application/lang"), ...$notUsed]);
            $this->assertSame([], $missing->values()->all(), $application);
        }
    }
}
