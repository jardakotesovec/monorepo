<?php

namespace Tests\Feature;

use App\Enums\WorkType;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\Submission;
use Tests\TestCase;

/** From the first question to the lists of the editors. */
final class SubmissionTest extends TestCase
{
    public function test_p2_a_book_is_submitted_without_a_series(): void
    {
        Series::create(['press_id' => $this->press->id, 'path' => 'plants', 'seq' => 1, 'title' => ['en' => 'Plants']]);
        $this->as($this->author)->getJson($this->url('submissionOptions'))->assertOk()
            ->assertJsonPath('data.canStart', true)
            ->assertJsonPath('data.sections.0.title.en', 'Plants');

        $data = ['locale' => 'en', 'title' => ['en' => 'On moss'], 'submissionRequirements' => true, 'privacyConsent' => true];
        $this->postJson($this->url('submissions'), $data)->assertUnprocessable()->assertJsonStructure(['errors' => ['workType']]);
        $id = $this->postJson($this->url('submissions'), [...$data, 'workType' => 'editedVolume'])
            ->assertCreated()->assertJsonPath('data.workType', 'editedVolume')->json('data.id');

        $this->submission = Submission::findOrFail($id);
        $this->assertSame([WorkType::EditedVolume, null], [$this->submission->work_type, $this->publication()->getAttribute('series_id')]);

        $this->patchJson($this->to(), ['workType' => 'monograph', 'locale' => 'en'])->assertOk()->assertJsonPath('data.workType', 'monograph');
        $this->patchJson($this->to(), ['commentsForTheEditors' => '<p>Hello</p>'])->assertOk()->assertJsonPath('data.workType', 'monograph');
        $this->patchJson($this->to(), ['workType' => 'unknown'])->assertJsonValidationErrors('workType');

        $this->addFile('submission', 'Manuscript.pdf', ['genreId' => $this->press->genres()->where('entry_key', 'MANUSCRIPT')->sole()->id]);
        $this->postJson($this->toPublication('chapters'), ['title' => ['en' => 'Moss']])->assertCreated();
        // A press does not ask for an abstract.
        $this->getJson($this->toPublication())->assertOk()->assertJsonPath('data.requirements.abstract', false);
        $this->getJson($this->to('wizard'))->assertOk()->assertJsonPath('data.problems', []);
        $this->postJson($this->to('submit'))->assertOk()->assertJsonPath('data.isDraft', false)->assertJsonPath('data.stage', 'submission');
        $this->patchJson($this->to(), ['workType' => 'editedVolume'])->assertForbidden();
    }

    public function test_p2_old_submissions_do_not_say_what_they_are(): void
    {
        $this->submission->newQuery()->toBase()->where('submission_id', $this->submission->id)->update(['work_type' => 0]);

        $this->as($this->editor)->getJson($this->to())->assertOk()->assertJsonPath('data.workType', 'unknown');
    }

    public function test_p1_editors_find_the_submissions_and_their_versions(): void
    {
        $this->as($this->editor)->getJson($this->url('submissions?view=assigned'))->assertOk()->assertJsonPath('data.0.id', $this->submission->id);
        $this->getJson($this->to())->assertOk()
            ->assertJsonCount(1, 'data.publications')
            ->assertJsonPath('data.stages.*.stage', ['submission', 'internalReview', 'review', 'copyediting', 'production']);
        $this->getJson($this->toPublication())->assertOk()->assertJsonPath('data.title.en', 'On moss')->assertJsonMissingPath('data.issueId');
    }

    public function test_editors_change_the_kind_of_book_and_whether_chapters_have_dates(): void
    {
        $this->as($this->editor)->patchJson($this->to('book'), ['workType' => 'editedVolume', 'hasChapterDates' => true])->assertOk()
            ->assertJsonPath('data.workType', 'editedVolume')->assertJsonPath('data.hasChapterDates', true);
        $this->patchJson($this->to('book'), ['workType' => 'monograph'])->assertOk()
            ->assertJsonPath('data.workType', 'monograph')->assertJsonPath('data.hasChapterDates', true);
        $this->patchJson($this->to('book'), ['workType' => 'unknown'])->assertJsonValidationErrors('workType');
        $this->as($this->author)->patchJson($this->to('book'), ['workType' => 'monograph'])->assertForbidden();
    }

    public function test_editors_say_where_a_book_stands_in_its_series(): void
    {
        $series = Series::create(['press_id' => $this->press->id, 'path' => 'plants', 'seq' => 1, 'title' => ['en' => 'Plants']]);

        $this->as($this->editor)->patchJson($this->toPublication(), ['sectionId' => $series->id, 'seriesPosition' => 'Book 2'])->assertOk()
            ->assertJsonPath('data.sectionId', $series->id)->assertJsonPath('data.seriesPosition', 'Book 2');
        $this->patchJson($this->toPublication(), ['sectionId' => null, 'seriesPosition' => null])->assertOk()->assertJsonPath('data.seriesPosition', null);

        $this->submission->stageAssignments()->where('user_id', $this->author->id)->update(['can_change_metadata' => true]);
        $this->as($this->author)->patchJson($this->toPublication(), ['seriesPosition' => 'Book 1'])->assertJsonValidationErrors('seriesPosition');
    }
}
