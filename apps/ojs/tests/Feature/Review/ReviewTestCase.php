<?php

namespace Tests\Feature\Review;

use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Tests\ReadsSentMail;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** A submission in its first review round, with an editor and an author. */
abstract class ReviewTestCase extends TestCase
{
    use ReadsSentMail, RefreshDatabase;

    protected Journal $journal;

    protected Submission $submission;

    protected ReviewRound $round;

    protected User $editor;

    protected User $author;

    /** Of the submission. */
    protected string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        Storage::fake('local');
        $this->createSite();
        $this->journal = Journal::factory()->create(['num_weeks_per_response' => 2, 'num_weeks_per_review' => 5]);
        $this->submission = Submission::factory()->create(['context_id' => $this->journal->id, 'stage_id' => WorkflowStage::Review]);
        $publication = $this->submission->currentPublication()->first();
        $publication->update(['title' => ['en' => 'On moss']]);
        Contributor::factory()->create(['publication_id' => $publication->id, 'given_name' => ['en' => 'Ana'], 'family_name' => ['en' => 'Silva']]);
        $this->round = ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'publication_id' => $publication->id, 'status' => ReviewRoundStatus::PendingReviewers]);
        $this->editor = $this->person('Edda', 'Editor', 'editor@example.org');
        $this->assign($this->editor, $this->submission, Role::SectionEditor);
        $this->author = $this->person('Ana', 'Silva', 'author@example.org');
        $this->assign($this->author, $this->submission, Role::Author);
        $this->url = "{$this->urlOfJournal()}/submissions/{$this->submission->id}";
        Sanctum::actingAs($this->editor);
    }

    protected function urlOfJournal(): string
    {
        return "/api/v2/journals/{$this->journal->path}";
    }

    protected function person(string $given, string $family, string $email): User
    {
        return User::factory()->create(['given_name' => ['en' => $given], 'family_name' => ['en' => $family], 'email' => $email])->fresh();
    }

    protected function reviewer(string $family = 'Reviewer', string $email = 'reviewer@example.org'): User
    {
        return tap($this->person('Rita', $family, $email), fn (User $user) => $this->giveRole($user, Role::Reviewer, $this->journal));
    }

    /** @param array<string, mixed> $attributes */
    protected function review(array $attributes = [], ?User $reviewer = null): ReviewAssignment
    {
        $review = ReviewAssignment::factory()->create([
            'review_round_id' => $this->round->id,
            'reviewer_id' => ($reviewer ?? $this->reviewer(email: fake()->unique()->safeEmail()))->id,
            ...$attributes,
        ]);
        app(AccessResolver::class)->forget();

        return $review->fresh();
    }

    /** @param array<string, mixed> $attributes */
    protected function accepted(array $attributes = [], ?User $reviewer = null): ReviewAssignment
    {
        return $this->review(['date_confirmed' => now(), 'step' => 3, ...$attributes], $reviewer);
    }

    /** @param array<string, mixed> $attributes */
    protected function submitted(array $attributes = [], ?User $reviewer = null): ReviewAssignment
    {
        return $this->accepted(['date_completed' => now(), 'considered' => ReviewConsideration::New, 'step' => 4, ...$attributes], $reviewer);
    }

    /** @param array<string, mixed> $attributes */
    protected function released(array $attributes = [], ?User $reviewer = null): ReviewAssignment
    {
        return $this->submitted(['review_method' => ReviewMethod::Open, 'considered' => ReviewConsideration::Considered, 'date_considered' => now(), ...$attributes], $reviewer);
    }

    protected function actAs(User $user): User
    {
        app(AccessResolver::class)->forget();

        Sanctum::actingAs($user);

        return $user;
    }
}
