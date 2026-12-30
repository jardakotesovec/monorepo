<?php

namespace Tests\Feature\Api;

use Illuminate\Encryption\Encrypter;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Installation\ApplicationVersion;
use Pkp\Core\Jobs\DeleteContextJob;
use Pkp\Core\Mail\Reviews\ReviewReminder;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\FailedJob;
use Pkp\Core\Models\ScheduledTask;
use Pkp\Core\Support\LatestVersion;
use Tests\ActsAsSiteAdmin;
use Tests\ReadsAuditLog;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class SystemApiTest extends TestCase
{
    use ActsAsSiteAdmin, ReadsAuditLog, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        $this->createSite();
        Storage::fake('local');
        Storage::fake('public');
        config(['queue.default' => 'database', 'view.compiled' => Storage::disk('local')->path('')]);
        $this->actAsSiteAdmin();
        $this->collectAuditLog();
    }

    public function test_it_describes_the_server_without_secrets(): void
    {
        app(ApplicationVersion::class)->record();
        config(['mail.mailers.smtp.password' => 'mail-secret', 'pkp.legacy_secret' => 'legacy-secret']);

        $response = $this->getJson('/api/v2/site/system')->assertOk()
            ->assertJsonPath('data.version', '4.0.0')
            ->assertJsonPath('data.versionHistory.0.version', '4.0.0.0')
            ->assertJsonPath('data.server.php', PHP_VERSION)
            ->assertJsonPath('data.extensions.intl', true)
            ->assertJsonPath('data.storage.private.isWritable', true)
            ->assertJsonPath('data.queue.waiting', 0)
            ->assertJsonPath('data.latestVersion', null);

        foreach (['mail-secret', 'legacy-secret', config('app.key'), (string) config('database.connections.'.config('database.default').'.password')] as $secret) {
            if ($secret !== '') {
                $this->assertStringNotContainsString($secret, $response->content());
            }
        }
    }

    public function test_it_says_that_worker_or_cron_are_missing(): void
    {
        app(ApplicationVersion::class)->record();
        DeleteContextJob::dispatch(Journal::factory()->create());
        $warnings = fn () => $this->getJson('/api/v2/site/system')->assertOk()->json('data.warnings');

        config(['pkp.web_runner.enabled' => false, 'auth.password_timeout' => 0]);
        $this->assertSame([], $warnings());

        $this->travel(2)->hours();
        $this->assertSame([__('admin.warning.noWorker')], $warnings());

        $this->travel(1)->day();
        $this->assertSame([__('admin.warning.noWorker'), __('admin.warning.noCron')], $warnings());

        ScheduledTask::query()->create(['name' => 'model:prune', 'last_started_at' => now()]);
        $this->assertSame([__('admin.warning.noWorker')], $warnings());

        config(['pkp.web_runner.enabled' => true]);
        $this->assertSame([], $warnings());
    }

    public function test_the_newest_version_is_asked_for_in_the_background(): void
    {
        config(['pkp.updates.identify' => false]);
        Http::fake(['*' => Http::response('<version><application>ojs2</application><release>9.1.0.2</release><date>2030-01-01</date><info>https://example.org</info></version>')]);
        $this->artisan('ojs:updates:check')->assertSuccessful();

        Http::assertSent(fn ($request) => ! str_contains($request->url(), 'id='));
        $this->getJson('/api/v2/site/system')->assertJsonPath('data.latestVersion.version', '9.1.0.2')->assertJsonPath('data.isUpdateAvailable', true);
    }

    public function test_nonsense_instead_of_a_version_is_ignored(): void
    {
        Http::fake(['*' => Http::response('<html><body>Please log in')]);
        $this->artisan('ojs:updates:check')->assertSuccessful();

        $this->assertNull(app(LatestVersion::class)->get());
    }

    public function test_the_cache_is_cleared(): void
    {
        Cache::put('something', 1);

        $this->deleteJson('/api/v2/site/cache')->assertNoContent();

        $this->assertNull(Cache::get('something'));
        $this->assertAudited(AuditEvent::CacheCleared);
    }

    public function test_everybody_can_be_signed_out(): void
    {
        config(['session.driver' => 'array']);
        $this->deleteJson('/api/v2/site/sessions')->assertConflict();
    }

    public function test_sessions_in_the_database_are_deleted(): void
    {
        config(['session.driver' => 'database']);
        app('session')->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $admin = $this->actAsSiteAdmin();
        $admin->forceFill(['remember_token' => 'token'])->save();
        DB::table('sessions')->insert(['id' => 'abc', 'payload' => '', 'last_activity' => time()]);

        $this->deleteJson('/api/v2/site/sessions')->assertNoContent();

        $this->assertFalse(DB::table('sessions')->where('id', 'abc')->exists());
        $this->assertNull($admin->fresh()->remember_token);
        $this->assertAudited(AuditEvent::AllSessionsEnded);
    }

    public function test_failed_jobs_are_listed_without_their_contents(): void
    {
        $this->failedJob(['data' => ['command' => 'O:secret-key', 'commandName' => DeleteContextJob::class]]);

        $response = $this->getJson('/api/v2/site/failedJobs')->assertOk()
            ->assertJsonPath('data.0.name', 'DeleteContextJob')
            ->assertJsonPath('data.0.error', 'PDOException: No connection')
            ->assertJsonPath('data.0.can.retry', true);

        $this->assertStringNotContainsString('secret', $response->content());
    }

    public function test_a_failed_job_says_where_it_failed_but_not_with_what(): void
    {
        $id = $this->failedJob();
        FailedJob::query()->whereKey($id)->update(['exception' => implode("\n", [
            'RuntimeException: No connection in /app/Jobs/Send.php:12', 'Stack trace:',
            "#0 /app/Jobs/Send.php(12): App\\Jobs\\Send->to('secret@example.o...', Object(Pkp\\Core\\Models\\User))",
            '#1 [internal function]: App\\Jobs\\Send->handle()', '#2 {main}',
        ])]);

        $this->getJson("/api/v2/site/failedJobs/$id")->assertOk()
            ->assertJsonPath('data.connection', 'database')
            ->assertJsonPath('data.trace', ['#0 /app/Jobs/Send.php(12): App\Jobs\Send->to()', '#1 [internal function]: App\Jobs\Send->handle()']);
        $this->getJson('/api/v2/site/failedJobs/99999')->assertNotFound();
    }

    public function test_waiting_jobs_are_listed_without_their_contents(): void
    {
        DeleteContextJob::dispatch(Journal::factory()->create());

        $response = $this->getJson('/api/v2/site/jobs')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.isQueueReadable', true)
            ->assertJsonPath('data.0.name', 'DeleteContextJob')
            ->assertJsonPath('data.0.attempts', 0)
            ->assertJsonPath('data.0.isRunning', false)
            ->assertJsonPath('data.0.createdAt', now()->toAtomString());
        $this->assertStringNotContainsString('command', $response->content());

        config(['queue.default' => 'redis']);
        $this->getJson('/api/v2/site/jobs')->assertOk()->assertJsonPath('meta.isQueueReadable', false)->assertJsonPath('data', []);
    }

    public function test_a_failed_job_is_put_into_the_queue_again(): void
    {
        $id = $this->failedJob();

        $this->postJson("/api/v2/site/failedJobs/$id/retry")->assertNoContent();

        $this->assertDatabaseEmpty('failed_jobs');
        $this->assertDatabaseCount('jobs', 1);
        $this->postJson("/api/v2/site/failedJobs/$id/retry")->assertNotFound();
    }

    public function test_jobs_that_nothing_can_run_do_not_stop_the_others(): void
    {
        $email = ['commandName' => SendQueuedMailable::class];
        $withoutCode = [
            $this->failedJob(['data' => ['commandName' => 'PKP\jobs\metadata\MetadataChangedJob', 'command' => 'x']]),
            $this->failedJob(['displayName' => 'Plugins\Gone\Reminder', 'data' => [...$email, 'command' => Crypt::encrypt('O:21:"Plugins\Gone\Reminder":0:{}')]]),
        ];
        $unreadable = $this->failedJob(['displayName' => ReviewReminder::class, 'data' => [...$email, 'command' => new Encrypter(str_repeat('k', 32), 'aes-256-cbc')->encrypt('x')]]);
        $broken = $this->failedJob();
        FailedJob::query()->whereKey($broken)->update(['connection' => 'gone']);
        $this->failedJob();

        foreach (array_fill_keys($withoutCode, 'withoutCode') + [$unreadable => 'unreadable'] as $id => $reason) {
            $this->getJson("/api/v2/site/failedJobs/$id")->assertJsonPath('data.can.retry', false)->assertJsonPath('data.obstacle', __("admin.jobs.failed.$reason"));
            $this->postJson("/api/v2/site/failedJobs/$id/retry")->assertConflict()
                ->assertJsonPath('code', 'job_cannot_run')->assertJsonPath('detail', __("admin.jobs.failed.$reason"));
        }
        $this->assertStringContainsString('[gone]', $this->postJson("/api/v2/site/failedJobs/$broken/retry")->assertConflict()->json('detail'));

        $this->postJson('/api/v2/site/failedJobs/retry')->assertOk()->assertExactJson(['data' => ['retried' => 1, 'refused' => 4]]);

        $this->assertSame([...$withoutCode, $unreadable, $broken], FailedJob::query()->orderBy('id')->pluck('id')->all());
        $this->assertDatabaseCount('jobs', 1);
    }

    public function test_failed_jobs_are_deleted(): void
    {
        $id = $this->failedJob();
        $this->failedJob();
        $this->failedJob();

        $this->deleteJson("/api/v2/site/failedJobs/$id")->assertNoContent();
        $this->assertDatabaseCount('failed_jobs', 2);
        $this->deleteJson('/api/v2/site/failedJobs')->assertNoContent();
        $this->assertDatabaseEmpty('failed_jobs');
    }

    /** @param array<string, mixed> $payload */
    private function failedJob(array $payload = []): int
    {
        $command = serialize(new DeleteContextJob(Journal::factory()->create()));

        return FailedJob::create([
            'connection' => 'database',
            'queue' => 'default',
            'payload' => ['uuid' => 'x', 'displayName' => DeleteContextJob::class, 'data' => ['commandName' => DeleteContextJob::class, 'command' => $command], ...$payload],
            'exception' => "PDOException: No connection (Connection: mysql, SQL: select 'secret')\n#0 file.php",
            'failed_at' => now(),
        ])->id;
    }
}
