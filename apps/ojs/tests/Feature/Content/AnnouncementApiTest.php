<?php

namespace Tests\Feature\Content;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\News\AnnouncementPosted;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\AnnouncementType;
use Pkp\Core\Models\Site;
use Tests\ActsAsSiteAdmin;

final class AnnouncementApiTest extends ContentTestCase
{
    use ActsAsSiteAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->url .= '/announcements';
    }

    public function test_an_announcement_is_created_and_changed(): void
    {
        $user = $this->actAs(Role::Manager);
        $type = AnnouncementType::factory()->for($this->journal)->create();

        $response = $this->postJson($this->url, [
            'title' => ['en' => 'Call for papers'], 'typeId' => $type->id, 'expiryDate' => '2090-01-31',
            'image' => ['uploadId' => $this->upload($user), 'altText' => 'A pen'],
        ])->assertCreated()->assertJson(['data' => ['typeId' => $type->id, 'expiryDate' => '2090-01-31', 'isActive' => true, 'image' => ['altText' => 'A pen'], 'can' => ['delete' => true]]]);
        $file = "journals/{$this->journal->id}/announcements/".basename($response->json('data.image.url'));
        Storage::disk('public')->assertExists($file);
        Mail::assertNothingQueued();

        $url = "$this->url/{$response->json('data.id')}";
        $this->patchJson($url, ['typeId' => null, 'description' => ['en' => '<p>More</p>']])->assertOk()
            ->assertJsonPath('data.typeId', null)->assertJsonPath('data.title.en', 'Call for papers');

        $this->deleteJson($url)->assertNoContent();
        Storage::disk('public')->assertMissing($file);
    }

    public function test_readers_are_told_when_the_editor_wants_it(): void
    {
        $this->actAs(Role::Manager);
        $this->journal->update(['enable_announcements' => true]);
        $reader = $this->userWithRole(Role::Reader, $this->journal);
        $announcement = $this->announcement();

        $this->patchJson("$this->url/$announcement->id", ['notifyReaders' => true])->assertOk();

        Mail::assertQueued(AnnouncementPosted::class, fn (AnnouncementPosted $mail) => $mail->hasTo($reader->email));
        Mail::assertQueuedCount(2);
    }

    public function test_nobody_is_told_while_announcements_are_switched_off(): void
    {
        $this->actAs(Role::Manager);
        $this->journal->update(['enable_announcements' => false]);

        $this->postJson($this->url, ['title' => ['en' => 'Draft'], 'notifyReaders' => true])->assertJsonValidationErrors(['notifyReaders']);
        $this->postJson($this->url, ['title' => ['en' => 'Draft'], 'notifyReaders' => false])->assertCreated();
        Mail::assertNothingQueued();
    }

    public function test_input_is_validated(): void
    {
        $this->actAs(Role::Manager);

        $this->postJson($this->url, ['typeId' => AnnouncementType::factory()->create()->id, 'expiryDate' => 'soon', 'image' => ['uploadId' => 1]])
            ->assertJsonValidationErrors(['title', 'typeId', 'expiryDate', 'image.uploadId']);
    }

    public function test_the_list_is_filtered(): void
    {
        $this->travelTo('2026-05-05 15:00');
        $this->actAs(Role::Manager);
        $type = AnnouncementType::factory()->for($this->journal)->create();
        $old = $this->announcement(['date_posted' => '2026-01-01', 'date_expire' => '2026-05-04']);
        $lastDay = $this->announcement(['date_posted' => '2026-02-01', 'date_expire' => '2026-05-05', 'title' => ['en' => 'River conference']]);
        $typed = $this->announcement(['date_posted' => '2026-03-01', 'type_id' => $type->id]);
        Announcement::factory()->create();

        $ids = fn (string $query) => $this->getJson("$this->url?$query")->assertOk()->json('data.*.id');
        $this->assertSame([$typed->id, $lastDay->id, $old->id], $ids(''));
        $this->assertSame([$typed->id, $lastDay->id], $ids('isActive=1'));
        $this->assertSame([$typed->id], $ids("typeIds[]=$type->id"));
        $this->assertSame([$lastDay->id], $ids('search=conference+river'));
    }

    public function test_the_site_has_announcements_of_its_own(): void
    {
        $this->announcement();
        $admin = $this->actAsSiteAdmin();
        $url = '/api/v2/site/announcements';

        $response = $this->postJson($url, ['title' => ['en' => 'Downtime'], 'image' => ['uploadId' => $this->upload($admin)]])->assertCreated();
        Storage::disk('public')->assertExists('site/announcements/'.basename($response->json('data.image.url')));
        $this->getJson($url)->assertOk()->assertJsonPath('data.*.id', [$response->json('data.id')]);
        $this->postJson($url, ['title' => ['en' => 'x'], 'notifyReaders' => true])->assertJsonValidationErrors(['notifyReaders']);
        $this->getJson("$url/{$this->announcement()->id}")->assertNotFound();
        $this->getJson("$this->url/{$response->json('data.id')}")->assertNotFound();
    }

    public function test_types_are_managed_and_leave_their_announcements(): void
    {
        $this->actAs(Role::Manager);
        $url = "/api/v2/journals/{$this->journal->path}/announcementTypes";

        $id = $this->postJson($url, ['name' => ['en' => 'Events']])->assertCreated()->json('data.id');
        $this->patchJson("$url/$id", ['name' => ['en' => 'Meetings']])->assertOk();
        $this->getJson($url)->assertJsonPath('data.0.name.en', 'Meetings');
        $this->postJson($url, [])->assertJsonValidationErrors(['name']);
        $this->patchJson("$url/".AnnouncementType::factory()->create()->id)->assertNotFound();

        $announcement = $this->announcement(['type_id' => $id]);
        $this->deleteJson("$url/$id")->assertNoContent();
        $this->assertNull($announcement->refresh()->type_id);
    }

    public function test_only_managers_can(): void
    {
        $id = $this->announcement()->id;
        $this->getJson($this->url)->assertUnauthorized();

        foreach ([Role::SectionEditor, Role::Reader] as $role) {
            $this->actAs($role);
            $this->getJson($this->url)->assertForbidden();
            $this->postJson($this->url)->assertForbidden();
            $this->patchJson("$this->url/$id")->assertForbidden();
            $this->deleteJson("$this->url/$id")->assertForbidden();
            $this->postJson("/api/v2/journals/{$this->journal->path}/announcementTypes")->assertForbidden();
        }

        $this->actingAs($this->userWithRole(Role::Manager, $this->journal), 'web')->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])->withHeader('Origin', config('app.url'));
        $this->getJson('/api/v2/site/announcements')->assertForbidden();
        $this->getJson('/api/v2/site/highlights')->assertForbidden();
    }

    public function test_the_list_does_not_query_per_announcement(): void
    {
        $this->actAs(Role::Manager);
        $this->announcement();

        $this->assertSameQueries($this->url, fn () => Announcement::factory()->count(4)->for($this->journal)->create());
        $this->assertInstanceOf(Site::class, Announcement::newFor(Site::current())->owner());
    }

    /** @param array<string, mixed> $attributes */
    private function announcement(array $attributes = []): Announcement
    {
        return Announcement::factory()->for($this->journal)->create($attributes);
    }
}
