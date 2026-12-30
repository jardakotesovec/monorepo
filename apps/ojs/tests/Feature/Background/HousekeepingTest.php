<?php

namespace Tests\Feature\Background;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\OaiResumptionToken;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;
use Pkp\Core\Support\CacheFiles;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class HousekeepingTest extends TestCase
{
    use RefreshDatabase;

    public function test_unused_uploads_are_deleted_after_a_day(): void
    {
        Storage::fake();
        $uploads = app(Uploads::class);
        $user = User::factory()->create();
        $old = $uploads->add(UploadedFile::fake()->create('old.pdf', 1), $user);
        $new = $uploads->add(UploadedFile::fake()->create('new.pdf', 1), $user);
        $old->update(['date_uploaded' => now()->subHours(25)]);

        $this->runTask('uploads:prune');

        $this->assertSame([$new->id], TemporaryFile::pluck('file_id')->all());
        Storage::assertMissing($old->path());
        Storage::assertExists($new->path());
    }

    public function test_invitations_are_deleted_when_they_have_expired(): void
    {
        $open = Invitation::factory()->create(['status' => InvitationStatus::Pending, 'expiry_date' => now()->addDay()]);
        $draft = Invitation::factory()->create(['status' => InvitationStatus::Draft, 'expiry_date' => null]);
        Invitation::factory()->create(['status' => InvitationStatus::Pending, 'expiry_date' => now()->subMinute()]);
        Invitation::factory()->create(['status' => InvitationStatus::Accepted, 'expiry_date' => now()->subMinute()]);
        Invitation::factory()->create(['status' => InvitationStatus::Draft, 'expiry_date' => null, 'updated_at' => now()->subMonths(2)]);
        $token = OaiResumptionToken::factory()->create(['expire' => now()->subMinute()]);

        $this->artisan('model:prune')->assertOk();
        $this->artisan('model:prune', ['--model' => [Invitation::class, OaiResumptionToken::class]])->assertOk();

        $this->assertEqualsCanonicalizing([$open->id, $draft->id], Invitation::pluck('invitation_id')->all());
        $this->assertModelMissing($token);
    }

    public function test_the_other_tasks_work(): void
    {
        foreach (['queue:prune-batches', 'queue:prune-failed', 'sanctum:prune-expired', 'auth:clear-resets'] as $name) {
            $task = collect(Schedule::events())->first(fn ($task) => str_contains((string) $task->command, $name));
            $this->assertNotNull($task, $name);
            $this->artisan(substr($task->command, strpos($task->command, $name)))->assertOk();
        }
    }

    private function runTask(string $name): void
    {
        collect(Schedule::events())->firstOrFail(fn ($task) => $task->description === $name)->run($this->app);
    }

    public function test_what_the_cache_keeps_no_longer_is_deleted(): void
    {
        $directory = Storage::fake('local')->path('cache');
        config(['cache.default' => 'file', 'cache.stores.file.path' => $directory, 'cache.stores.file.lock_path' => "$directory-locks"]);
        Cache::put('requests-of-a-visitor', 1, 60);
        Cache::put('for-today', 'kept', 7200);
        Cache::forever('for-ever', 'kept');

        $this->travel(1)->hour();
        (new CacheFiles)->deleteExpired();

        $this->assertCount(2, Storage::disk('local')->allFiles('cache'));
        $this->assertSame(['kept', 'kept'], [Cache::get('for-today'), Cache::get('for-ever')]);
    }
}
