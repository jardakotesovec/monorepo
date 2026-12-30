<?php

namespace Tests\Feature\Site;

use Illuminate\Support\Facades\Queue;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserCommentReport;

final class ArticleCommentsTest extends PageTestCase
{
    private Publication $article;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $this->journal->update(['enable_public_comments' => true]);
        $this->article = $this->article();
        $this->url = "/physics/article/view/{$this->article->submission_id}?section=comments";
    }

    public function test_everybody_reads_what_is_approved(): void
    {
        $writer = User::factory()->create();
        $this->comment('<p>Well <strong>done</strong></p>');
        $this->comment('Please wait', $writer, isApproved: false);

        $this->visit($this->url)->assertOk()->assertSee('Well <strong>done</strong>', false)->assertDontSee('Please wait')
            ->assertSeeInOrder(['Well <strong>done</strong>', __('userComment.login')], false)->assertDontSee('<textarea', false);
        $this->visit($this->url, $writer)->assertOk()->assertSee('Please wait')->assertSee(__('userComment.awaitingApprovalNotice'));

        $this->journal->update(['enable_public_comments' => false]);
        $this->visit($this->url)->assertOk()->assertDontSee('Well <strong>done', false);
    }

    public function test_who_is_signed_in_writes_plain_text(): void
    {
        $form = "/physics/article/comment/{$this->article->submission_id}";
        $back = "http://localhost/physics/en/article/view/{$this->article->submission_id}?section=comments";
        $this->post($form, ['text' => 'Hello'])->assertRedirect();
        $this->assertSame(0, UserComment::query()->count());

        $reader = $this->userWithRole(Role::Reader, $this->journal);
        $this->visit($this->url, $reader)->assertSee("action=\"http://localhost/physics/en/article/comment/{$this->article->submission_id}\"", false);
        $this->post($form, ['text' => ' <p> '])->assertRedirect();
        $this->post($form, ['text' => ''])->assertRedirect("$back#add-comment")->assertSessionHasErrors('text');
        $this->post($form, ['text' => 'If a < b & b < c'])->assertRedirect();

        $comment = UserComment::query()->latest('user_comment_id')->firstOrFail();
        $this->assertSame($reader->id, $comment->user_id);
        $this->assertFalse($comment->is_approved);
        $this->visit($this->url, $reader)->assertSee('If a &lt; b &amp; b &lt; c', false);
    }

    public function test_readers_report_and_delete(): void
    {
        $writer = User::factory()->create();
        $reader = User::factory()->create();
        $comment = $this->comment('Nonsense', $writer);
        $address = "/physics/article/comment/{$this->article->submission_id}/$comment->id";

        $this->actingAs($reader)->delete($address)->assertForbidden();
        $this->actingAs($reader)->post("$address/report", ['note' => ''])->assertSessionHasErrors('note', errorBag: "report-$comment->id")
            ->assertRedirect("http://localhost/physics/en/article/view/{$this->article->submission_id}?section=comments#comment-$comment->id");
        $this->followingRedirects()->actingAs($reader)->post("$address/report", ['note' => ' '])->assertOk()->assertSee("id=\"report-$comment->id-error\"", false);
        $this->actingAs($reader)->post("$address/report", ['note' => 'It is rude'])->assertRedirect();
        $this->assertSame('It is rude', UserCommentReport::query()->sole()->note);
        $this->visit($this->url, $reader)->assertSee(__('userComment.alreadyReported'));

        // A moderator does it in the list of all comments.
        $this->visit($this->url, $writer)->assertSee(__('userComment.deleteComment'));
        $this->visit($this->url, $this->userWithRole(Role::Manager, $this->journal))->assertDontSee(__('userComment.deleteComment'))->assertSee(__('userComment.reportComment'));

        $other = $this->article();
        $this->flushSession();
        $this->actingAs($writer)->delete("/physics/article/comment/$other->submission_id/$comment->id")->assertNotFound();
        $this->actingAs($writer)->delete($address)->assertRedirect();
        $this->assertModelMissing($comment);
    }

    public function test_an_orcid_that_nobody_confirmed_is_called_so(): void
    {
        $this->comment('One', User::factory()->create(['given_name' => ['en' => 'Ann'], 'family_name' => ['en' => 'Sure'], 'orcid' => 'https://orcid.org/0000-0002-1825-0097', 'is_orcid_verified' => true]));
        $this->comment('Two', User::factory()->create(['given_name' => ['en' => 'Bob'], 'family_name' => ['en' => 'Maybe'], 'orcid' => 'https://orcid.org/0000-0001-5109-3700']));

        $this->visit($this->url)->assertOk()
            ->assertSee('aria-label="View Ann Sure ORCID profile"', false)
            ->assertSee('aria-label="View Bob Maybe ORCID profile (unauthenticated)"', false);
    }

    public function test_an_article_that_is_not_published_takes_none(): void
    {
        $this->article->update(['status' => PublicationStatus::Queued]);

        $this->actingAs($this->userWithRole(Role::Manager, $this->journal))
            ->post("/physics/article/comment/{$this->article->submission_id}", ['text' => 'Hello'])->assertNotFound();
    }

    public function test_long_discussions_have_pages(): void
    {
        $this->journal->update(['items_per_page' => 50]);
        UserComment::factory()->approved()->count(51)->sequence(fn ($sequence) => ['comment_text' => "Number $sequence->index."])
            ->create(['publication_id' => $this->article->id, 'user_id' => User::factory()]);

        $this->visit($this->url)->assertSee('Number 50.')->assertDontSee('Number 0.')->assertSee('commentsPage=2')
            ->assertSee('<span class="article-tabs-trigger-count">51</span>', false);
        $this->visit("$this->url&commentsPage=2")->assertSee('Number 0.')->assertDontSee('Number 50.');
    }

    private function comment(string $text, ?User $writer = null, bool $isApproved = true): UserComment
    {
        return UserComment::factory()->state($isApproved ? ['is_approved' => true, 'approved_at' => now()] : [])->create([
            'publication_id' => $this->article->id, 'user_id' => $writer->id ?? User::factory(), 'comment_text' => $text,
        ]);
    }
}
