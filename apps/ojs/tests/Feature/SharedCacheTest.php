<?php

namespace Tests\Feature;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Pkp\Core\Actions\Contexts\CreateContext;
use Pkp\Core\Events\ContextCreated;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Routing\ContextDirectory;
use Pkp\Core\Support\SharedCache;
use RuntimeException;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** The other requests are other objects with the same cache. What they can read of the database is given to them. */
final class SharedCacheTest extends TestCase
{
    use RefreshDatabase;

    private SharedCache $cache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cache = $this->otherRequest();
        $this->assertSame(['old'], $this->cache->remember('things', fn () => ['old']));
    }

    public function test_it_reads_once(): void
    {
        $this->assertSame(['old'], $this->cache->remember('things', fn () => ['again']));
        $this->assertSame(['old'], $this->otherRequest()->remember('things', fn () => ['again']));
    }

    public function test_who_reads_during_the_transaction_leaves_nothing_behind(): void
    {
        DB::transaction(function () {
            $this->cache->forget('things');
            $this->assertSame(['new'], $this->cache->remember('things', fn () => ['new']));
            $this->assertSame(['old'], $this->otherRequest()->remember('things', fn () => ['old']));
        });

        $this->assertSame(['new'], $this->cache->remember('things', fn () => ['new']));
        $this->assertSame(['new'], $this->otherRequest()->remember('things', fn () => ['again']));
    }

    public function test_who_read_before_the_commit_and_writes_after_it_leaves_nothing_behind(): void
    {
        $this->cache->forget('things');

        $slow = $this->otherRequest()->remember('things', function () {
            DB::transaction(fn () => $this->cache->forget('things'));

            return ['old'];
        });

        $this->assertSame(['old'], $slow);
        $this->assertSame(['new'], $this->otherRequest()->remember('things', fn () => ['new']));
    }

    public function test_what_was_taken_back_is_not_kept(): void
    {
        DB::transaction(function () {
            $this->cache->forget('things');

            try {
                DB::transaction(function () {
                    $this->cache->forget('things');
                    $this->cache->remember('things', fn () => ['mistake']);
                    throw new RuntimeException;
                });
            } catch (RuntimeException) {
            }

            // The outer transaction has changed them, too, so the shared ones are still not right.
            $this->assertSame(['new'], $this->cache->remember('things', fn () => ['new']));
        });

        $this->assertSame(['new'], $this->cache->remember('things', fn () => ['new']));
    }

    public function test_a_new_journal_is_known_although_somebody_visits_another_one_meanwhile(): void
    {
        $this->createSite();
        Journal::factory()->create(['path' => 'first']);
        $before = [];
        // Reads what a visitor can see before the commit, and keeps it.
        Event::listen(ContextCreated::class, function () use (&$before) {
            $before = $this->otherRequest()->remember('journal-languages', fn () => ['first' => ['en']]);
        });

        app(CreateContext::class)->handle(['path' => 'second', 'name' => ['en' => 'Second'], 'acronym' => ['en' => 'S'], 'supported_locales' => ['en', 'fr_CA'], 'contact_name' => 'A', 'contact_email' => 'a@example.org'], null);

        $this->assertSame(['first' => ['en']], $before);
        $this->app->forgetScopedInstances();
        $this->assertSame(['en', 'fr_CA'], app(ContextDirectory::class)->locales('second'));
        $this->get('http://localhost/second')->assertRedirect('http://localhost/second/en');
        $this->get('http://localhost/second/en')->assertOk();
    }

    private function otherRequest(): SharedCache
    {
        return new SharedCache(app(Repository::class), DB::connection());
    }
}
