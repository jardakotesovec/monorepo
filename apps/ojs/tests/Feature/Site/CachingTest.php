<?php

namespace Tests\Feature\Site;

use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Galleys\Galley;

/** Browsers and programs that ask again do not get again what they have. */
final class CachingTest extends PageTestCase
{
    /** @return array<string, array{string}> */
    public static function pages(): array
    {
        return array_map(fn (string $path) => [$path], [
            'home' => '/physics/en',
            'issues' => '/physics/en/issue/archive',
            'article' => '/physics/en/article/view/{article}',
            'search' => '/physics/en/search',
            'LOCKSS' => '/physics/en/gateway/lockss',
            'feed' => '/physics/en/gateway/plugin/WebFeedGatewayPlugin/atom',
            'sitemap' => '/physics/sitemap',
        ]);
    }

    #[DataProvider('pages')]
    public function test_a_page_that_did_not_change_is_not_sent_again(string $path): void
    {
        $this->freezeTime();
        $this->journal->update(['enable_lockss' => true]);
        $article = $this->article(['title' => ['en' => 'Before'], 'issue_id' => $this->issue()->id]);
        $url = strtr($path, ['{article}' => $article->submission_id]);

        $first = $this->visit($url)->assertOk();
        $tag = (string) $first->headers->get('ETag');
        $this->assertNotSame('', $tag);

        // Also for another guest, who has another session.
        $this->withHeader('If-None-Match', $tag);
        $again = $this->visit($url)->assertStatus(304);
        $this->assertSame('', $again->getContent());

        $article->update(['title' => ['en' => 'After'], 'last_modified' => now()->addDay()]);
        $this->journal->update(['name' => ['en' => 'Physics Tomorrow']]);

        // A sitemap has no titles, but the time of the change.
        $this->visit($url)->assertOk();
    }

    public function test_no_cache_between_keeps_what_somebody_sees_who_is_signed_in(): void
    {
        $this->article();
        $guest = $this->visit('/physics/en')->assertOk();
        $this->assertStringContainsString('private', (string) $guest->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-cache', (string) $guest->headers->get('Cache-Control'));

        $this->withHeader('If-None-Match', (string) $guest->headers->get('ETag'));
        $this->visit('/physics/en', User::factory()->create())->assertOk();
    }

    public function test_a_file_that_did_not_change_is_not_sent_again(): void
    {
        $url = $this->file();
        $first = $this->visit($url)->assertOk();

        $this->withHeader('If-Modified-Since', (string) $first->headers->get('Last-Modified'));
        $this->visit($url)->assertStatus(304);
    }

    private function file(): string
    {
        Storage::fake('local');
        Storage::disk('local')->put('journals/1/salt.pdf', '%PDF');
        $article = $this->article();
        $file = SubmissionFile::factory()->inStage(FileStage::Galley)->create([
            'submission_id' => $article->submission_id,
            'file_id' => StoredFile::factory()->create(['path' => 'journals/1/salt.pdf', 'mimetype' => 'application/pdf'])->file_id,
        ]);
        $galley = Galley::factory()->for($article, 'publication')->create(['submission_file_id' => $file->submission_file_id, 'url_path' => null]);

        return "/physics/article/download/$article->submission_id/$galley->id";
    }
}
