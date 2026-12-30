<?php

namespace Tests\Feature\Review;

use Pkp\Core\Enums\Role;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

final class ReviewerSuggestionApiTest extends ReviewTestCase
{
    private Submission $draft;

    private string $suggestions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        $this->journal->update(['reviewer_suggestion_enabled' => true]);
        $this->draft = Submission::factory()->draft()->create(['context_id' => $this->journal->id]);
        $this->assign($this->author, $this->draft, Role::Author);
        $this->suggestions = "{$this->urlOfJournal()}/submissions/{$this->draft->id}/reviewerSuggestions";
        $this->actAs($this->author);
    }

    public function test_authors_suggest_reviewers(): void
    {
        $this->postJson($this->suggestions, ['email' => 'x', 'orcid' => 'https://orcid.org/0000-0000-0000-0000'])
            ->assertJsonValidationErrors(['givenName', 'affiliation', 'suggestionReason', 'email', 'orcid']);
        $id = $this->postJson($this->suggestions, $this->suggested())->assertCreated()
            ->assertJsonPath('data.name', 'Sam Seer')->assertJsonPath('data.outcome', null)
            ->assertJsonPath('data.can', ['update' => true, 'delete' => true])->json('data.id');
        $this->assertSame($this->author->id, ReviewerSuggestion::sole()->suggesting_user_id);

        $this->postJson($this->suggestions, $this->suggested(['email' => 'SAM@example.org']))->assertJsonValidationErrors('email');
        $this->patchJson("$this->suggestions/$id", ['email' => 'Sam@example.org', 'orcid' => 'https://orcid.org/0000-0002-1825-0097'])
            ->assertOk()->assertJsonPath('data.orcid', 'https://orcid.org/0000-0002-1825-0097')->assertJsonPath('data.affiliation.en', 'Moss Institute');
        $this->getJson($this->suggestions)->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("$this->suggestions/$id")->assertNoContent();
    }

    public function test_the_list_is_closed_when_the_submission_is_complete(): void
    {
        $id = $this->postJson($this->suggestions, $this->suggested())->json('data.id');
        $this->draft->update(['submission_progress' => '']);
        $this->actAs($this->userWithRole(Role::Manager, $this->journal));

        $this->getJson($this->suggestions)->assertOk()->assertJsonPath('data.0.can.update', false);
        $this->postJson($this->suggestions, $this->suggested(['email' => 'b@example.org']))->assertConflict()->assertJsonPath('code', 'already_submitted');
        $this->patchJson("$this->suggestions/$id", [])->assertConflict();
        $this->deleteJson("$this->suggestions/$id")->assertConflict();
    }

    public function test_the_journal_has_to_want_suggestions(): void
    {
        $this->journal->update(['reviewer_suggestion_enabled' => false]);

        $this->postJson($this->suggestions, $this->suggested())->assertConflict()->assertJsonPath('code', 'suggestions_disabled');
    }

    public function test_only_editors_learn_what_came_of_it(): void
    {
        $reviewer = $this->reviewer('Known', 'known@example.org');
        $reader = User::factory()->create(['email' => 'reader@example.org']);
        $own = "$this->url/reviewerSuggestions";
        ReviewerSuggestion::factory()->create(['submission_id' => $this->submission->id, 'email' => 'Known@example.org', 'approved_at' => now(), 'reviewer_id' => $reviewer->id]);
        $this->review(reviewer: $reviewer);
        ReviewerSuggestion::factory()->create(['submission_id' => $this->submission->id, 'email' => 'reader@example.org']);
        ReviewerSuggestion::factory()->create(['submission_id' => $this->submission->id, 'email' => 'nobody@example.org']);

        $this->assertSame([null, null, null], $this->getJson($own)->assertOk()->json('data.*.outcome'));
        $this->assertStringNotContainsString(now()->toIso8601String(), $this->getJson($own)->getContent());

        $this->actAs($this->editor);
        $this->getJson($own)->assertOk()
            ->assertJsonPath('data.0.outcome', ['approvedAt' => now()->toIso8601String(), 'account' => ['id' => $reviewer->id, 'name' => 'Rita Known', 'email' => $reviewer->email, 'isReviewer' => true, 'reviewRoundIds' => [$this->round->id]]])
            ->assertJsonPath('data.1.outcome.account.id', $reader->id)
            ->assertJsonPath('data.1.outcome.account.isReviewer', false)
            ->assertJsonPath('data.1.outcome.account.reviewRoundIds', [])
            ->assertJsonPath('data.2.outcome.account', null);
        $this->assertSameQueries($own, fn () => ReviewerSuggestion::factory()->count(4)->create(['submission_id' => $this->submission->id]));
    }

    public function test_others_are_refused(): void
    {
        $id = $this->postJson($this->suggestions, $this->suggested())->json('data.id');
        $this->getJson("$this->url/reviewerSuggestions/$id")->assertNotFound();

        $reviewer = $this->reviewer();
        $this->review(reviewer: $reviewer);
        $this->actAs($reviewer);
        $this->getJson("$this->url/reviewerSuggestions")->assertForbidden();
        $this->postJson("$this->url/reviewerSuggestions", $this->suggested())->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function suggested(array $changes = []): array
    {
        return [
            'givenName' => ['en' => 'Sam'], 'familyName' => ['en' => 'Seer'], 'email' => 'sam@example.org',
            'affiliation' => ['en' => 'Moss Institute'], 'suggestionReason' => ['en' => '<p>Knows moss</p>'],
            ...$changes,
        ];
    }
}
