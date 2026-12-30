<?php

namespace Tests\Feature\Publications;

use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Galleys\Galley;

final class AnonymityTest extends PublicationTestCase
{
    private const array SECRETS = ['Lovelace', 'Ada', 'Secret Lab', 'lovelace@example.org', 'Secret Fund', 'Secret Data', 'ada-lovelace', 'Secret statement'];

    public function test_a_reviewer_of_a_double_anonymous_review_never_learns_who_wrote_it(): void
    {
        $submission = $this->secretive();
        $this->actAs($this->reviewer($submission, ReviewMethod::DoubleAnonymous));

        foreach ([$this->to($submission), $this->toPublication($submission->currentPublication), $this->toPublication($submission->currentPublication, 'citations')] as $url) {
            $content = $this->getJson($url)->assertOk()->getContent();

            foreach (self::SECRETS as $secret) {
                $this->assertStringNotContainsString($secret, $content, $url);
            }
        }

        $this->getJson($this->to($submission))->assertJsonPath('data.authorsShort', null)->assertJsonPath('data.reviewRound', null)
            ->assertJsonMissingPath('data.commentsForTheEditors');
        $this->getJson($this->toPublication($submission->currentPublication))->assertJsonPath('data.title.en', 'Notes')
            ->assertJsonMissingPath('data.copyrightHolder')->assertJsonMissingPath('data.defaultRights');

        foreach (['contributors', 'dataCitations', 'galleys', 'jats'] as $part) {
            $this->getJson($this->toPublication($submission->currentPublication, $part))->assertForbidden();
        }
        $contributor = $submission->currentPublication->contributors()->first();
        $this->getJson($this->toPublication($submission->currentPublication, "contributors/$contributor->id"))->assertForbidden();
        $this->getJson($this->to($submission, 'funders'))->assertForbidden();
    }

    public function test_other_reviewers_learn_the_names_but_nothing_private(): void
    {
        $submission = $this->secretive();
        $this->actAs($this->reviewer($submission, ReviewMethod::Open));

        $this->getJson($this->toPublication($submission->currentPublication, 'contributors'))->assertOk()
            ->assertJsonPath('data.0.name', 'Ada Lovelace')
            ->assertJsonMissingPath('data.0.email')
            ->assertJsonMissingPath('data.0.competingInterests');
        $this->getJson($this->to($submission, 'funders'))->assertForbidden();
        $this->getJson($this->toPublication($submission->currentPublication))->assertJsonMissingPath('data.fundingStatement');
        $this->patchJson($this->toPublication($submission->currentPublication), ['title' => ['en' => 'x']])->assertForbidden();
    }

    public function test_authors_learn_nothing_about_the_reviewers(): void
    {
        $submission = $this->secretive();
        $reviewer = $this->reviewer($submission, ReviewMethod::Anonymous);
        $this->actAs($this->author($submission));

        $content = $this->getJson($this->to($submission))->assertOk()
            ->assertJsonPath('data.reviewRound.round', 1)->getContent();

        $this->assertStringNotContainsString($reviewer->email, $content);
        $this->assertStringNotContainsString($reviewer->name(), $content);
    }

    private function secretive(): Submission
    {
        $submission = $this->submission([
            'title' => ['en' => 'Notes'],
            'url_path' => 'ada-lovelace',
            'copyright_holder' => ['en' => 'Lovelace'],
            'funding_statement' => ['en' => 'Secret statement'],
            'data_availability' => ['en' => 'Secret statement'],
            'rights' => ['en' => 'Lovelace'],
            'source' => ['en' => 'Lovelace'],
            'supporting_agencies' => ['en' => [['name' => 'Secret Fund']]],
        ], WorkflowStage::Review);
        $submission->update(['comments_for_the_editors' => 'Yours, Lovelace']);
        $person = $this->contributor($submission->currentPublication, [
            'given_name' => ['en' => 'Ada'], 'family_name' => ['en' => 'Lovelace'], 'email' => 'lovelace@example.org', 'competing_interests' => ['en' => 'None'],
        ]);
        Affiliation::factory()->create(['author_id' => $person->id, 'name' => ['en' => 'Secret Lab']]);
        Funder::factory()->for($submission)->create(['name' => ['en' => 'Secret Fund']]);
        DataCitation::factory()->for($submission->currentPublication)->create(['title' => 'Secret Data']);
        Galley::factory()->for($submission->currentPublication)->create();

        return $submission;
    }

    private function reviewer(Submission $submission, ReviewMethod $method): User
    {
        $round = ReviewRound::factory()->for($submission)->create();

        return tap($this->userWithRole(Role::Reviewer, $this->journal), fn (User $user) => ReviewAssignment::factory()->create([
            'submission_id' => $submission->id, 'review_round_id' => $round->id, 'reviewer_id' => $user->id, 'review_method' => $method,
        ]));
    }
}
