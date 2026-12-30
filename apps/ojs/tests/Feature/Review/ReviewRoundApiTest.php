<?php

namespace Tests\Feature\Review;

use Illuminate\Http\UploadedFile;
use Pkp\Core\Actions\Review\SaveAuthorResponse;
use Pkp\Core\Actions\Review\UpdateReviewRoundStatus;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\ReviewRoundAuthorResponse;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Review\ReviewRoundProgress;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/** Where the rounds stand, revised versions and what the authors answer. */
final class ReviewRoundApiTest extends ReviewTestCase
{
    public function test_editors_and_authors_see_the_rounds(): void
    {
        $this->submitted();
        $this->accepted();
        $url = "$this->url/reviewRounds";

        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'reviewsReady')
            ->assertJsonPath('data.0.isCurrent', true)
            ->assertJsonPath('data.0.reviews', ['active' => 2, 'submitted' => 1, 'confirmed' => 0, 'required' => 0])
            ->assertJsonPath('data.0.authorResponse.authors', [['id' => $this->author->id, 'name' => $this->author->name()]])
            ->assertJsonPath('data.0.can', ['assignReviewer' => true, 'createReviewer' => true, 'manageAuthorResponse' => true, 'requestAuthorResponse' => false, 'submitAuthorResponse' => false]);

        $this->actAs($this->author);
        $this->getJson("$url/{$this->round->id}")->assertOk()
            // Not even how many reviewers there are.
            ->assertJsonPath('data.reviews', null)
            ->assertJsonPath('data.authorResponse.authors', null)
            ->assertJsonPath('data.statusText', __('author.submission.roundStatus.reviewsReady'))
            ->assertJsonPath('data.can.assignReviewer', false);

        $reviewer = $this->reviewer();
        $this->review(reviewer: $reviewer);
        $this->actAs($reviewer);
        $this->getJson($url)->assertForbidden();
    }

    public function test_the_rounds_need_no_more_queries_when_there_are_more(): void
    {
        $this->submitted();
        $this->assertSameQueries("$this->url/reviewRounds", function () {
            foreach ([2, 3, 4] as $number) {
                $round = ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'round' => $number, 'publication_id' => $this->round->publication_id]);
                $this->submitted(['review_round_id' => $round->id, 'round' => $number]);
            }
        });
    }

    public function test_nor_when_more_people_take_part(): void
    {
        $this->assertSameQueries("$this->url/reviewRounds", function () {
            foreach ([Role::Author, Role::Author, Role::Assistant, Role::SectionEditor] as $role) {
                $this->assign(User::factory()->create(), $this->submission, $role);
            }
        });
    }

    public function test_nothing_is_read_twice(): void
    {
        $this->submitted();

        foreach (['reviewRounds', 'possibleDecisions'] as $path) {
            $queries = $this->queriesOf(fn () => $this->getJson("$this->url/$path")->assertOk());
            $ofReviews = array_filter($queries, fn (string $query) => str_contains($query, 'review_assignments') && ! str_contains($query, 'reviewer_id'));
            $this->assertSame(array_unique($ofReviews), $ofReviews);
            $this->assertCount(1, $ofReviews, implode("\n", $ofReviews));
        }
    }

    public function test_the_stored_status_follows_from_the_reviews_as_they_are_now(): void
    {
        $review = $this->review();
        $round = $this->round->fresh('reviewAssignments');
        $review->update(['date_response_due' => today()->subDay()]);

        app(UpdateReviewRoundStatus::class)->handle($round);

        $this->assertSame(ReviewRoundStatus::ReviewsOverdue, $this->round->fresh()->status);
    }

    public function test_authors_are_those_who_still_have_the_role_in_this_stage(): void
    {
        $names = fn () => array_column($this->getJson("$this->url/reviewRounds")->assertOk()->json('data.0.authorResponse.authors'), 'id');
        $second = User::factory()->create();
        $this->assign($second, $this->submission, Role::Author);
        $this->assign(User::factory()->create(), $this->submission, Role::Author, stages: [WorkflowStage::Production]);
        $this->assign(User::factory()->create(['disabled' => 1]), $this->submission, Role::Author);
        $this->assertSame([$this->author->id, $second->id], $names());

        $second->memberships()->update(['date_end' => now()->subDay()]);
        $this->assertSame([$this->author->id], $names());
    }

    public function test_the_status_follows_from_the_reviews(): void
    {
        $this->assertSame(ReviewRoundStatus::PendingReviewers, $this->currentStatus());

        $review = $this->review();
        $this->assertSame(ReviewRoundStatus::PendingReviews, $this->currentStatus());
        $review->update(['date_response_due' => today()]);
        $this->assertSame(ReviewRoundStatus::PendingReviews, $this->currentStatus());
        $review->update(['date_response_due' => today()->subDay()]);
        $this->assertSame(ReviewRoundStatus::ReviewsOverdue, $this->currentStatus());
        $review->update(['declined' => true]);
        $this->assertSame(ReviewRoundStatus::PendingReviewers, $this->currentStatus());
        $done = $this->submitted();
        $this->assertSame(ReviewRoundStatus::ReviewsReady, $this->currentStatus());
        $done->update(['considered' => ReviewConsideration::Considered, 'date_considered' => now()]);
        $this->assertSame(ReviewRoundStatus::ReviewsCompleted, $this->currentStatus());

        $recommender = $this->person('Rolf', 'Recommender', 'rolf@example.org');
        $this->assign($recommender, $this->submission, Role::SectionEditor, ['recommend_only' => 1]);
        $this->assertSame(ReviewRoundStatus::PendingRecommendations, $this->currentStatus());
        Decision::factory()->create(['submission_id' => $this->submission->id, 'review_round_id' => $this->round->id, 'editor_id' => $recommender->id, 'decision' => DecisionType::RecommendAccept, 'stage_id' => WorkflowStage::Review]);
        $this->assertSame(ReviewRoundStatus::RecommendationsCompleted, $this->currentStatus());

        // Without anybody left who reviews, somebody can still recommend something.
        Decision::query()->delete();
        $done->update(['cancelled' => true]);
        $this->assertSame(ReviewRoundStatus::PendingRecommendations, $this->currentStatus());
        ReviewAssignment::query()->delete();
        $this->assertSame(ReviewRoundStatus::PendingReviewers, $this->currentStatus());
    }

    public function test_a_revised_version_is_noticed(): void
    {
        $this->round->update(['status' => ReviewRoundStatus::RevisionsRequested]);
        Decision::factory()->create(['submission_id' => $this->submission->id, 'review_round_id' => $this->round->id, 'editor_id' => $this->editor->id, 'decision' => DecisionType::RequestRevisions, 'stage_id' => WorkflowStage::Review, 'date_decided' => now()]);
        UserNotification::factory()->create([
            'user_id' => $this->author->id, 'context_id' => $this->journal->id, 'type' => NotificationType::DecisionRequestRevisions,
            'assoc_type' => $this->submission->getMorphClass(), 'assoc_id' => $this->submission->id,
        ]);
        $this->travel(1)->minutes();
        $upload = app(Uploads::class)->add(UploadedFile::fake()->create('v2.pdf', 10, 'application/pdf'), $this->author);
        $genre = Genre::factory()->create(['context_id' => $this->journal->id]);

        $this->actAs($this->author);
        $id = $this->postJson("$this->url/files", ['uploadId' => $upload->id, 'fileStage' => 'reviewRevision', 'reviewRoundId' => $this->round->id, 'genreId' => $genre->id])
            ->assertSuccessful()->json('data.id');

        $this->assertSame(ReviewRoundStatus::RevisionsSubmitted, $this->round->refresh()->status);
        $this->assertSame(0, UserNotification::where('user_id', $this->author->id)->count());
        $this->assertCount(1, $this->sentMail('editor@example.org'));
        $this->getJson("$this->url/reviewRounds")->assertJsonPath('data.0.wereRevisionsRequested', true);

        // Of the next file only who has been here since.
        $send = fn () => $this->postJson("$this->url/files", [
            'uploadId' => app(Uploads::class)->add(UploadedFile::fake()->create('v3.pdf', 10, 'application/pdf'), $this->author)->id,
            'fileStage' => 'reviewRevision', 'reviewRoundId' => $this->round->id, 'genreId' => $genre->id,
        ])->assertSuccessful()->json('data.id');
        $more = [$send()];
        $this->assertCount(1, $this->sentMail('editor@example.org'));
        $this->travel(1)->minutes();
        $this->editor->forceFill(['date_last_login' => now()])->save();
        $more[] = $send();
        $this->assertCount(2, $this->sentMail('editor@example.org'));
        $more[] = $send();
        $this->assertCount(2, $this->sentMail('editor@example.org'));
        $this->travel(25)->hours();
        $more[] = $send();
        $this->assertCount(3, $this->sentMail('editor@example.org'));
        collect($more)->each(fn (int $file) => $this->deleteJson("$this->url/files/$file")->assertNoContent());

        $this->deleteJson("$this->url/files/$id")->assertNoContent();
        $this->assertSame(ReviewRoundStatus::RevisionsRequested, $this->round->refresh()->status);
        $this->assertSame(NotificationType::DecisionRequestRevisions, UserNotification::where('user_id', $this->author->id)->sole()->type);
    }

    public function test_the_authors_are_asked_to_answer_the_reviews(): void
    {
        $this->freezeSecond();
        $review = $this->submitted();
        $url = "$this->url/reviewRounds/{$this->round->id}/authorResponse";

        $message = ['subject' => 'Please answer', 'body' => '<p>What do you say?</p>'];

        $this->postJson("$url/request")->assertJsonValidationErrors('message');
        $this->postJson("$url/request", ['message' => $message])->assertConflict()->assertJsonPath('code', 'reviews_not_confirmed');
        $review->update(['considered' => ReviewConsideration::Considered, 'date_considered' => now()]);
        $this->getJson("$url/letter")->assertOk()->assertJsonPath('data.templates.0.key', 'REQUEST_REVIEW_ROUND_AUTHOR_RESPONSE');
        $this->postJson("$url/request", ['message' => $message])->assertOk()
            ->assertJsonPath('data.authorResponse.requestedAt', now()->toIso8601String())
            ->assertJsonPath('data.can.requestAuthorResponse', false);
        $this->assertSame('Please answer', $this->sentMail('author@example.org')->sole()->getSubject());
        $this->postJson("$url/request", ['message' => $message])->assertConflict()->assertJsonPath('code', 'already_requested');
        $this->assertSame(SubmissionLogEvent::AuthorResponseRequested, $this->submission->eventLog()->sole()->event_type);
    }

    public function test_the_request_takes_copies_and_files(): void
    {
        $this->released();
        $url = "$this->url/reviewRounds/{$this->round->id}/authorResponse/request";
        $upload = app(Uploads::class)->add(UploadedFile::fake()->createWithContent('hints.txt', 'Hints'), $this->editor);
        $message = ['subject' => 'Please answer', 'body' => '<p>See the file</p>', 'cc' => ['cc@example.org'], 'uploadIds' => [$upload->id]];

        $this->postJson($url, ['message' => [...$message, 'cc' => ['nobody'], 'uploadIds' => [$upload->id + 1]]])->assertJsonValidationErrors(['message.cc.0', 'message.uploadIds.0']);
        $this->postJson($url, ['message' => $message])->assertOk();

        $mail = $this->sentMail('author@example.org')->sole();
        $this->assertSame('cc@example.org', $mail->getCc()[0]->getAddress());
        $this->assertSame('hints.txt', $mail->getAttachments()[0]->getFilename());
    }

    public function test_an_author_with_a_disabled_account_is_not_asked(): void
    {
        $this->journal->update(['notify_all_authors' => true]);
        $this->released();
        $second = $this->person('Ben', 'Moreau', 'second@example.org');
        $this->assign($second, $this->submission, Role::Author);
        foreach (['Author@example.org', 'Second@example.org', 'without.account@example.org', 'Without.Account@example.org', 'cc@example.org', 'bcc@example.org'] as $email) {
            Contributor::factory()->create(['publication_id' => $this->round->publication_id, 'email' => $email]);
        }
        $names = fn () => array_column($this->getJson("$this->url/reviewRounds")->assertOk()->json('data.0.authorResponse.authors'), 'name');
        $url = "$this->url/reviewRounds/{$this->round->id}/authorResponse";
        $letter = $this->getJson("$url/letter")->assertOk();
        $this->assertSame(['Ana Silva', 'Ben Moreau'], $names());
        $this->assertSame('Ana Silva, Ben Moreau', $letter->json('data.variables.en.recipientName'));

        // While the editor writes. The names stand in the text already.
        $this->author->update(['disabled' => 1]);
        $this->postJson("$url/request", ['message' => [
            'subject' => 'Please answer', 'body' => '<p>Hello Ana Silva, Ben Moreau</p>', 'cc' => ['CC@example.org'], 'bcc' => ['bcc@example.org'],
        ]])->assertOk();

        $request = $this->sentMail('second@example.org')->sole();
        $this->assertCount(1, $request->getTo());
        $this->assertStringContainsString('Hello Ana Silva, Ben Moreau', $request->getHtmlBody());
        $copies = $this->sentMail()->reject(fn (Email $email) => $email === $request);
        // Everybody else on the list of contributors, and nobody twice.
        $contributor = Contributor::query()->orderBy('author_id')->firstOrFail();
        $this->assertEqualsCanonicalizing(
            [$contributor->email, 'Author@example.org', 'without.account@example.org'],
            $copies->flatMap(fn (Email $email) => array_map(fn (Address $address) => $address->getAddress(), $email->getTo()))->all(),
        );
        foreach ($copies as $copy) {
            $this->assertStringContainsString('was sent to Ben Moreau from', $copy->getHtmlBody());
        }

        $this->assertSame(['Ben Moreau'], $names());
        $this->author->update(['disabled' => 0]);
        $this->assertSame(['Ana Silva', 'Ben Moreau'], $names());
    }

    public function test_nobody_is_asked_if_the_accounts_of_all_authors_are_disabled(): void
    {
        $this->journal->update(['notify_all_authors' => true]);
        $this->released();
        $url = "$this->url/reviewRounds/{$this->round->id}/authorResponse";
        $message = ['subject' => 'Please answer', 'body' => '<p>What do you say?</p>', 'cc' => ['cc@example.org'], 'bcc' => ['bcc@example.org']];
        $this->getJson("$this->url/reviewRounds")->assertJsonPath('data.0.can.requestAuthorResponse', true);

        $this->author->update(['disabled' => 1]);
        $this->getJson("$this->url/reviewRounds")->assertOk()
            ->assertJsonPath('data.0.authorResponse.authors', [])->assertJsonPath('data.0.can.requestAuthorResponse', false);
        $this->getJson("$url/letter")->assertOk()->assertJsonPath('data.variables.en.recipientName', '');
        $this->postJson("$url/request", ['message' => $message])->assertConflict()->assertJsonPath('code', 'no_authors')
            ->assertJsonPath('detail', 'No authors are assigned to this submission. A response cannot be requested.');
        $this->assertCount(0, $this->sentMail());
        $this->assertFalse($this->round->refresh()->is_author_response_requested);
        $this->assertSame(0, $this->submission->eventLog()->count());

        $this->author->update(['disabled' => 0]);
        $this->actAs($this->author);
        $this->getJson("$this->url/reviewRounds")->assertJsonPath('data.0.can.submitAuthorResponse', false);
        $this->actAs($this->editor);
        $this->getJson("$this->url/reviewRounds")->assertJsonPath('data.0.authorResponse.authors.0.name', 'Ana Silva')->assertJsonPath('data.0.can.requestAuthorResponse', true);
        $this->postJson("$url/request", ['message' => $message])->assertOk();
    }

    public function test_the_response_stays_when_the_account_of_its_author_is_disabled(): void
    {
        $this->round->authorResponse()->create(['user_id' => $this->author->id, 'text' => ['en' => '<p>Thanks</p>']]);
        $this->author->update(['disabled' => 1]);

        $this->getJson("$this->url/reviewRounds")->assertOk()
            ->assertJsonPath('data.0.authorResponse.authors', [])->assertJsonPath('data.0.authorResponse.submittedBy', 'Ana Silva');
        $this->getJson("$this->url/reviewRounds/{$this->round->id}/authorResponse")->assertOk()
            ->assertJsonPath('data.submittedById', $this->author->id)->assertJsonPath('data.submittedBy', 'Ana Silva')
            ->assertJsonPath('data.can.confirm', true)->assertJsonPath('data.can.delete', true);
    }

    public function test_a_journal_can_ask_before_all_reviews_are_there(): void
    {
        $this->journal->update(['num_reviews_per_submission' => 1]);
        $this->released();
        $this->accepted();

        $this->getJson("$this->url/reviewRounds")->assertJsonPath('data.0.can.requestAuthorResponse', true);
    }

    public function test_what_the_authors_are_sent_has_only_confirmed_reviews(): void
    {
        $this->journal->update(['num_reviews_per_submission' => 1]);
        $confirmed = $this->released();
        $early = $this->submitted();
        ReviewComment::factory()->create(['assoc_id' => $confirmed->id, 'submission_id' => $this->submission->id, 'comments' => 'Checked words', 'viewable' => true]);
        ReviewComment::factory()->create(['assoc_id' => $early->id, 'submission_id' => $this->submission->id, 'comments' => 'Unchecked words', 'viewable' => true]);

        $this->postJson("$this->url/reviewRounds/{$this->round->id}/authorResponse/request", ['message' => ['subject' => 'x', 'body' => '{$allReviewerComments}']])->assertOk();
        $body = $this->sentMail('author@example.org')->sole()->getHtmlBody();
        $this->assertStringContainsString('Checked words', $body);
        $this->assertStringNotContainsString('Unchecked words', $body);
    }

    public function test_an_author_answers_and_an_editor_confirms(): void
    {
        $contributor = Contributor::query()->firstOrFail();
        $foreign = Contributor::factory()->create();
        $url = "$this->url/reviewRounds/{$this->round->id}/authorResponse";
        $answer = ['text' => ['en' => '<p>Thank you</p>'], 'contributorIds' => [$contributor->id]];
        $changed = fn () => array_column($this->submission->eventLog()->orderByDesc('log_id')->first()->data['changes'], 'labelKey');

        $this->postJson($url, $answer)->assertForbidden();
        $this->actAs($this->author);
        $this->getJson($url)->assertNotFound();
        $this->postJson($url, $answer)->assertConflict()->assertJsonPath('code', 'not_requested');
        $this->round->update(['is_author_response_requested' => true, 'date_author_response_requested' => now()]);
        $this->postJson($url, [...$answer, 'contributorIds' => [$foreign->id]])->assertJsonValidationErrors('contributorIds.0');
        $this->postJson($url, [])->assertJsonValidationErrors(['text', 'contributorIds']);
        $this->getJson("$this->url/reviewRounds")->assertJsonPath('data.0.can.submitAuthorResponse', true);
        $this->postJson($url, $answer)->assertCreated()
            ->assertJsonPath('data.text.en', '<p>Thank you</p>')->assertJsonPath('data.contributors.0.name', 'Ana Silva')
            ->assertJsonPath('data.isConfirmed', false)->assertJsonPath('data.can.update', false);
        $this->postJson($url, $answer)->assertConflict()->assertJsonPath('code', 'already_answered');
        $one = "$url/".ReviewRoundAuthorResponse::query()->sole()->id;
        $this->patchJson($one, $answer)->assertForbidden();
        $this->assertSame(['submission.event.field.authorResponse', 'submission.event.field.associatedAuthors'], $changed());
        $this->getJson($url)->assertOk()->assertJsonMissingPath('data.lastModifiedBy');
        $this->postJson("$one/confirm")->assertForbidden();
        $this->deleteJson($one)->assertForbidden();

        $this->actAs($this->editor);
        // Who deletes the contributor is told that the response loses the name, and it cannot lose the last one.
        $contributors = "$this->url/publications/$contributor->publication_id/contributors";
        $this->getJson($contributors)->assertJsonPath('data.0.id', $contributor->id)->assertJsonPath('data.0.hasAuthorResponse', true);
        $this->actAs($this->userWithRole(Role::Manager, $this->journal));
        $this->deleteJson("$contributors/$contributor->id")->assertConflict()->assertJsonPath('code', 'only_author_of_response');
        $this->actAs($this->editor);
        $this->patchJson($one, ['text' => ['en' => '<p>Thanks</p>']])->assertOk()->assertJsonPath('data.text.en', '<p>Thanks</p>')->assertJsonCount(1, 'data.contributors')
            ->assertJsonPath('data.lastModifiedBy', $this->editor->name())->assertJsonPath('data.isPublicWhenConfirmed', false);
        $this->assertSame(['submission.event.field.authorResponse'], $changed());
        $this->postJson("$one/revertConfirmation")->assertConflict()->assertJsonPath('code', 'not_confirmed');
        $public = $this->released(['is_review_publicly_visible' => true]);
        $this->getJson($url)->assertJsonPath('data.isPublicWhenConfirmed', true);
        $private = $this->accepted();
        $this->getJson($url)->assertJsonPath('data.isPublicWhenConfirmed', false);
        $public->delete();
        $private->delete();
        $this->postJson("$one/confirm")->assertOk()->assertJsonPath('data.isConfirmed', true)->assertJsonPath('data.confirmedBy', $this->editor->name());
        $this->postJson("$one/revertConfirmation")->assertOk()->assertJsonPath('data.can.confirm', true);
        $this->deleteJson($one)->assertNoContent();
        $this->assertSame(0, ReviewRoundAuthorResponse::count());
        $this->assertFalse($this->round->refresh()->is_author_response_requested);
        $this->assertSame([
            SubmissionLogEvent::AuthorResponseSubmitted, SubmissionLogEvent::AuthorResponseModified, SubmissionLogEvent::AuthorResponseConfirmed,
            SubmissionLogEvent::AuthorResponseUnconfirmed, SubmissionLogEvent::AuthorResponseDeleted,
        ], $this->submission->eventLog()->orderBy('log_id')->get()->map->event_type->all());
    }

    public function test_authors_can_explain_a_revised_version_without_being_asked(): void
    {
        $this->round->update(['status' => ReviewRoundStatus::RevisionsRequested]);
        $this->actAs($this->author);

        $this->getJson("$this->url/reviewRounds")->assertJsonPath('data.0.can.submitAuthorResponse', true);
    }

    public function test_an_assistant_does_not_speak_with_the_authors(): void
    {
        $assistant = $this->userWithRole(Role::Assistant, $this->journal);
        $this->assign($assistant, $this->submission, Role::Assistant);
        $this->actAs($assistant);

        $this->postJson("$this->url/reviewRounds/{$this->round->id}/authorResponse/request", ['message' => ['subject' => 'x', 'body' => 'x']])->assertForbidden();
    }

    public function test_only_the_response_that_the_editor_has_seen_is_changed(): void
    {
        $url = "$this->url/reviewRounds/{$this->round->id}/authorResponse";
        $answer = fn (string $text) => $this->round->authorResponse()->create(['user_id' => $this->author->id, 'text' => ['en' => $text]]);
        $seen = $answer('<p>The first</p>');
        $seen->delete();
        $new = $answer('<p>Another</p>');

        $this->deleteJson("$url/$seen->id")->assertNotFound();
        $this->postJson("$url/$seen->id/confirm")->assertNotFound();
        $this->postJson("$url/$seen->id/revertConfirmation")->assertNotFound();
        $this->patchJson("$url/$seen->id", ['text' => ['en' => '<p>Corrected</p>']])->assertNotFound();

        $this->assertFalse($new->refresh()->isConfirmed());
        $this->assertSame('<p>Another</p>', $new->text->in('en'));
    }

    public function test_the_history_has_the_response_in_all_its_languages(): void
    {
        $response = $this->round->authorResponse()->create(['user_id' => $this->author->id, 'text' => ['en' => '<p>Thanks</p>']]);
        app(SaveAuthorResponse::class)->correct($this->round, $response, ['fr_CA' => '<p>Merci</p>'], null, $this->editor);
        $event = $this->submission->eventLog()->sole();

        $this->getJson("$this->url/activity/events/$event->log_id/changes")->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.before', '<p><strong>English</strong></p><p>Thanks</p>')
            ->assertJsonPath('data.0.after', '<p><strong>English</strong></p><p>Thanks</p><p><strong>Français (Canada)</strong></p><p>Merci</p>');
    }

    /** @phpstan-impure */
    private function currentStatus(): ReviewRoundStatus
    {
        return app(ReviewRoundProgress::class)->of($this->round->fresh());
    }
}
