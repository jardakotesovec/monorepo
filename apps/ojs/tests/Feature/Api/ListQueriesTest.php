<?php

namespace Tests\Feature\Api;

use Closure;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** Lists without a test class that says so itself: a longer one needs no more queries. */
final class ListQueriesTest extends TestCase
{
    use RefreshDatabase;

    /** @return iterable<string, array{string, Closure(Submission): mixed}> */
    public static function lists(): iterable
    {
        yield 'genres' => ['genres', fn (Submission $submission) => Genre::factory()->create(['context_id' => $submission->context_id])];
        yield 'library of the journal' => ['libraryFiles', fn (Submission $submission) => LibraryFile::factory()->create(['context_id' => $submission->context_id])];
        yield 'library of a submission' => ['submissions/{id}/libraryFiles', fn (Submission $submission) => LibraryFile::factory()
            ->create(['context_id' => $submission->context_id, 'submission_id' => $submission->id])];
        yield 'revisions of a file' => ['submissions/{id}/files/{file}/revisions', fn (Submission $submission) => SubmissionFile::query()->sole()
            ->revisions()->create(['file_id' => StoredFile::factory()->create()->id])];
    }

    /** @param Closure(Submission): mixed $add */
    #[DataProvider('lists')]
    public function test_a_longer_list_needs_no_more_queries(string $path, Closure $add): void
    {
        $this->createSite();
        $submission = Submission::factory()->create();
        $file = SubmissionFile::factory()->create(['submission_id' => $submission->id]);
        $this->actingAs($this->userWithRole(Role::Manager, $submission->context));
        $url = "/api/v2/journals/{$submission->context->path}/".strtr($path, ['{id}' => $submission->id, '{file}' => $file->id]);
        $count = function () use ($url): array {
            app(AccessResolver::class)->forget();
            DB::flushQueryLog();
            DB::enableQueryLog();

            return [count($this->getJson($url)->assertOk()->json('data')), count(DB::getQueryLog())];
        };

        $add($submission);
        $count();
        [$short, $before] = $count();
        array_map(fn () => $add($submission), range(1, 5));
        [$long, $after] = $count();

        $this->assertSame($short + 5, $long);
        $this->assertSame($before, $after);
        $this->assertLessThanOrEqual(16, $after);
    }
}
