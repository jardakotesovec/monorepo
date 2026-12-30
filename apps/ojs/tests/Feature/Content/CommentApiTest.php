<?php

namespace Tests\Feature\Content;

use App\Models\Issue;
use Illuminate\Support\Facades\Auth;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserCommentReport;
use Pkp\Core\Models\UserNotification;

final class CommentApiTest extends ContentTestCase
{
    private Publication $publication;

    private string $public;

    protected function setUp(): void
    {
        parent::setUp();
        $this->journal->update(['enable_public_comments' => true]);
        $this->publication = $this->article(Issue::factory()->for($this->journal)->create(['published' => true, 'date_published' => now()]));
        $this->public = "$this->url/publicComments?submissionId={$this->publication->submission_id}";
        $this->url .= '/comments';
    }

    public function test_a_comment_waits_for_a_moderator(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->journal);
        $writer = $this->actAs(Role::Reader);

        $id = $this->postJson($this->url, ['submissionId' => $this->publication->submission_id, 'text' => '<p>Well <script>x</script>done</p>'])
            ->assertCreated()->assertJson(['data' => ['status' => 'waiting', 'isMine' => true, 'publicationId' => $this->publication->id, 'can' => ['delete' => true, 'report' => false]]])
            ->json('data.id');
        $this->assertStringNotContainsString('script', UserComment::find($id)->comment_text);
        $this->assertSame([$manager->id], $this->notified(NotificationType::UserCommentPosted));

        $this->getJson($this->public)->assertOk()->assertJsonPath('data.*.id', [$id]);
        $this->actAs(Role::Reader);
        $this->getJson($this->public)->assertOk()->assertJsonCount(0, 'data');

        $this->actingAs($manager);
        $this->postJson("$this->url/$id/approve")->assertOk()->assertJsonPath('data.status', 'approved')->assertJsonPath('data.moderatorName', $manager->name());
        $this->assertSame([], $this->notified(NotificationType::UserCommentPosted));

        $this->visitor();
        $this->getJson($this->public)->assertOk()->assertJsonPath('data.0.author.name', $writer->name())->assertJsonPath('data.0.isMine', false)
            ->assertJsonMissingPath('data.0.reportCount')->assertDontSee($writer->email);
    }

    public function test_a_hidden_comment_differs_from_one_that_waits(): void
    {
        $comment = $this->comment();
        $this->actAs(Role::Manager);
        $this->postJson("$this->url/$comment->id/hide")->assertOk()->assertJsonPath('data.status', 'hidden')->assertJsonPath('data.approvedAt', null);

        $this->visitor();
        $this->getJson($this->public)->assertJsonCount(0, 'data');
    }

    public function test_only_published_articles_are_commented(): void
    {
        $this->actAs(Role::Reader);
        $unpublished = $this->article(Issue::factory()->for($this->journal)->create(), PublicationStatus::Queued);
        $foreign = Publication::factory()->create(['status' => PublicationStatus::Published, 'date_published' => now()]);

        foreach ([$unpublished, $foreign] as $publication) {
            $this->postJson($this->url, ['submissionId' => $publication->submission_id, 'text' => 'Hello'])->assertNotFound();
            UserComment::factory()->approved()->create(['publication_id' => $publication->id]);
        }
        $this->getJson("/api/v2/journals/{$this->journal->path}/publicComments?publicationIds[]=$unpublished->id&publicationIds[]=$foreign->id")->assertOk()->assertJsonCount(0, 'data');
        $this->postJson($this->url, ['text' => '<p> </p>'])->assertJsonValidationErrors(['submissionId', 'text']);
        $this->getJson("/api/v2/journals/{$this->journal->path}/publicComments")->assertJsonValidationErrors(['submissionId']);
    }

    public function test_readers_report_a_comment_once(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->journal);
        $comment = $this->comment();
        $waiting = UserComment::factory()->create(['publication_id' => $this->publication->id]);
        $reader = $this->actAs(Role::Reader);

        $this->postJson("$this->url/$comment->id/reports", [])->assertJsonValidationErrors(['note']);
        $this->postJson("$this->url/$comment->id/reports", ['note' => 'Rude'])->assertNoContent();
        $this->postJson("$this->url/$comment->id/reports", ['note' => 'Rude'])->assertConflict();
        $this->postJson("$this->url/$waiting->id/reports", ['note' => 'x'])->assertNotFound();
        $this->deleteJson("$this->url/$waiting->id")->assertNotFound();
        $this->deleteJson("$this->url/$comment->id")->assertForbidden();
        $this->assertSame([$manager->id], $this->notified(NotificationType::UserCommentReported));

        $this->actingAs($manager);
        $report = $this->getJson("$this->url/$comment->id/reports")->assertOk()->assertJsonPath('data.0.note', 'Rude')->assertJsonPath('data.0.user.id', $reader->id)->assertJsonStructure(['data' => [['user' => ['name', 'affiliation', 'orcid']]]])->json('data.0.id');
        $this->deleteJson("$this->url/$waiting->id/reports/$report")->assertNotFound();
        $this->deleteJson("$this->url/$comment->id/reports/$report")->assertNoContent();
        $this->assertSame([], $this->notified(NotificationType::UserCommentReported));

        UserCommentReport::factory()->count(2)->create(['user_comment_id' => $comment->id]);
        $this->deleteJson("$this->url/$comment->id/reports")->assertNoContent();
        $this->assertSame(0, $comment->reports()->count());
    }

    public function test_writers_and_moderators_delete(): void
    {
        $writer = $this->actAs(Role::Reader);
        $this->deleteJson("$this->url/{$this->comment(['user_id' => $writer->id])->id}")->assertNoContent();

        $comment = $this->comment();
        UserCommentReport::factory()->create(['user_comment_id' => $comment->id]);
        $this->actAs(Role::Manager);
        $this->deleteJson("$this->url/$comment->id")->assertNoContent();
        $this->assertDatabaseEmpty('user_comments');
        $this->assertDatabaseEmpty('user_comment_reports');
    }

    public function test_moderators_filter(): void
    {
        $approved = $this->comment();
        $waiting = UserComment::factory()->create(['publication_id' => $this->publication->id]);
        UserCommentReport::factory()->create(['user_comment_id' => $approved->id]);
        $foreign = UserComment::factory()->create();
        $this->actAs(Role::Manager);

        $ids = fn (string $query) => $this->getJson("$this->url?$query")->assertOk()->json('data.*.id');
        $this->assertSame([$waiting->id, $approved->id], $ids(''));
        $this->assertSame([$waiting->id], $ids('isApproved=0'));
        $this->assertSame([$approved->id], $ids('isReported=1'));
        $this->assertSame([$waiting->id], $ids('isReported=0'));
        $this->assertSame([$waiting->id], $ids("userIds[]=$waiting->user_id"));
        $this->assertSame([], $ids('publicationIds[]=999999'));
        $this->getJson("$this->url/$foreign->id")->assertNotFound();
        $this->postJson("$this->url/$foreign->id/approve")->assertNotFound();
    }

    public function test_only_moderators_moderate(): void
    {
        $comment = $this->comment();
        $this->postJson($this->url)->assertUnauthorized();

        foreach ([Role::SectionEditor, Role::Author] as $role) {
            $this->actAs($role);
            $this->getJson($this->url)->assertForbidden();
            $this->getJson("$this->url/$comment->id")->assertForbidden();
            $this->postJson("$this->url/$comment->id/approve")->assertForbidden();
            $this->postJson("$this->url/$comment->id/hide")->assertForbidden();
            $this->getJson("$this->url/$comment->id/reports")->assertForbidden();
            $this->deleteJson("$this->url/$comment->id/reports")->assertForbidden();
        }
    }

    public function test_nothing_works_while_comments_are_off(): void
    {
        $comment = $this->comment();
        $this->journal->update(['enable_public_comments' => false]);
        $this->getJson($this->public)->assertUnauthorized();

        $this->actAs(Role::Manager);
        $this->getJson($this->public)->assertForbidden();
        $this->getJson($this->url)->assertForbidden();
        $this->postJson($this->url, ['submissionId' => $this->publication->submission_id, 'text' => 'x'])->assertForbidden();
        $this->deleteJson("$this->url/$comment->id")->assertForbidden();
    }

    public function test_lists_do_not_query_per_comment(): void
    {
        $this->comment();
        $this->actAs(Role::Manager);
        $more = fn () => UserComment::factory()->approved()->count(3)->create(['publication_id' => $this->publication->id])
            ->push(UserComment::factory()->create(['publication_id' => $this->article($this->publication->issue)->id]));

        $this->assertSameQueries($this->url, $more);
        $this->assertSameQueries($this->public, $more);
    }

    /** @param array<string, mixed> $attributes */
    private function comment(array $attributes = []): UserComment
    {
        return UserComment::factory()->approved()->create(['publication_id' => $this->publication->id, ...$attributes]);
    }

    private function visitor(): void
    {
        Auth::forgetGuards();
        $this->flushSession();
    }

    /** @return list<int> */
    private function notified(NotificationType $type): array
    {
        return UserNotification::query()->where('type', $type)->pluck('user_id')->all();
    }
}
