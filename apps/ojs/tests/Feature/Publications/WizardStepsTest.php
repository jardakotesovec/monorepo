<?php

namespace Tests\Feature\Publications;

use Pkp\Core\Enums\WizardStep;
use Pkp\Core\Extensions\Contracts\SubmissionStep;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Support\Localized;

/** Steps that plugins add to the wizard. That of the example plugin is in its FundingTest. */
final class WizardStepsTest extends PublicationTestCase
{
    private Submission $submission;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enablePlugin('funding', $this->journal);
        $this->submission = $this->draft($this->actAs(User::factory()->create()));
    }

    public function test_a_step_has_its_place_also_if_the_one_after_it_is_not_used(): void
    {
        app(Extensions::class)->add(SubmissionStep::class, LastStep::class, 'funding');
        app(Extensions::class)->add(SubmissionStep::class, SuggestingStep::class, 'funding');

        $this->journal->update(['reviewer_suggestion_enabled' => false]);
        $this->assertSame(['editors', 'funding:suggesting', 'funding:last', 'review'], array_slice($this->steps(), -4));
        $this->journal->update(['reviewer_suggestion_enabled' => true]);
        $this->assertSame(['editors', 'funding:suggesting', 'reviewerSuggestions', 'funding:last', 'review'], array_slice($this->steps(), -5));
    }

    public function test_a_step_can_be_for_some_sections_only(): void
    {
        app(Extensions::class)->add(SubmissionStep::class, LastStep::class, 'funding');
        $this->assertContains('funding:last', $this->steps());
        $this->postJson($this->to($this->submission, 'saveForLater'), ['step' => 'funding:last'])->assertOk();

        $notes = Section::factory()->for($this->journal)->create(['title' => ['en' => LastStep::NOT_IN]]);
        $this->submission->currentPublication->update(['section_id' => $notes->id]);

        $this->assertNotContains('funding:last', $this->steps());
        $this->getJson($this->to($this->submission, 'wizard'))->assertJsonPath('data.step', 'files');
        $this->postJson($this->to($this->submission, 'saveForLater'), ['step' => 'funding:last'])->assertJsonValidationErrors('step');
    }

    /** @return list<string> */
    private function steps(): array
    {
        return $this->getJson($this->to($this->submission, 'wizard'))->assertOk()->json('data.steps.*.step');
    }
}

class LastStep implements SubmissionStep
{
    public const string NOT_IN = 'Notes';

    public function name(): string
    {
        return 'last';
    }

    public function label(): string
    {
        return 'Last';
    }

    public function help(Journal $journal): Localized
    {
        return new Localized;
    }

    public function before(): WizardStep
    {
        return WizardStep::Review;
    }

    public function isFor(Submission $submission): bool
    {
        return $submission->currentPublication->section?->title->in('en') !== self::NOT_IN;
    }

    public function properties(): array
    {
        return [];
    }
}

final class SuggestingStep extends LastStep
{
    public function name(): string
    {
        return 'suggesting';
    }

    public function before(): WizardStep
    {
        return WizardStep::ReviewerSuggestions;
    }
}
