<?php

namespace Tests\Feature;

use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Tests\TestCase;

/** From the first question to the lists of the moderators. */
final class SubmissionTest extends TestCase
{
    public function test_s1_moderators_find_the_preprints_and_their_versions(): void
    {
        $this->as($this->editor)->getJson($this->url('submissions?view=assigned'))->assertOk()->assertJsonPath('data.0.id', $this->submission->id);
        $this->getJson($this->to())->assertOk()
            ->assertJsonCount(1, 'data.publications')
            ->assertJsonPath('data.stages.*.stage', ['production']);
        $this->getJson($this->toPublication())->assertOk()->assertJsonPath('data.title.en', 'On moss')
            ->assertJsonPath('data.relationStatus', 'unknown')->assertJsonMissingPath('data.issueId');
        // Nobody has to be asked for the galleys: the author brings them.
        $this->assertFalse($this->publication()->galleys()->exists());
        $this->getJson($this->to())->assertJsonPath('data.notices', []);
    }

    public function test_s2_the_wizard_asks_for_galleys_the_licence_and_the_relation(): void
    {
        $id = $this->as($this->author)->postJson($this->url('submissions'), [
            'locale' => 'en', 'title' => ['en' => 'On moss'], 'sectionId' => $this->server->sections()->firstOrFail()->id, 'submissionRequirements' => true, 'privacyConsent' => true,
        ])->assertCreated()->json('data.id');
        $this->submission = Submission::findOrFail($id);
        $this->assertSame(WorkflowStage::Production, $this->submission->stage_id);

        $this->patchJson($this->toPublication(), ['abstract' => ['en' => '<p>Moss is green.</p>']])->assertOk();
        $wizard = $this->getJson($this->to('wizard'))->assertOk()->assertJsonPath('data.steps.*.step', ['galleys', 'details', 'contributors', 'editors', 'review']);
        $this->assertSame(['galleys', 'licenseUrl', 'relationStatus'], collect($wizard->json('data.problems'))->pluck('property')->sort()->values()->all());
        $this->postJson($this->to('submit'))->assertJsonValidationErrors(['galleys', 'licenseUrl', 'relationStatus']);

        $missing = fn () => $this->getJson($this->to('wizard'))->assertOk()->collect('data.problems')->where('property', 'galleys')->pluck('message')->all();
        $this->assertSame(['You must upload at least one Preprint Text file.'], $missing());
        $dataSet = $this->postJson($this->toPublication('galleys'), ['label' => 'Data', 'locale' => 'en'])->assertCreated()->json('data.id');
        $this->addFile('galley', 'Data.csv', ['galleyId' => $dataSet, 'genreId' => $this->server->genres()->where('supplementary', 1)->orderBy('genre_id')->first()->id]);
        $this->assertSame(['You must upload at least one Preprint Text file.'], $missing());
        $this->deleteJson($this->toPublication("galleys/$dataSet"))->assertNoContent();
        SubmissionFile::query()->delete();

        $this->addGalley();
        $this->assertSame([], $missing());
        $this->assertStringStartsWith("contexts/{$this->server->id}/submissions/$id/", SubmissionFile::query()->sole()->file->path);
        $this->patchJson($this->toPublication(), ['licenseUrl' => 'https://creativecommons.org/licenses/by/4.0', 'relationStatus' => 'published', 'vorDoi' => 'https://doi.org/10.1234/moss'])
            ->assertOk()->assertJsonPath('data.licenseUrl', 'https://creativecommons.org/licenses/by/4.0')->assertJsonPath('data.vorDoi', 'https://doi.org/10.1234/moss');
        $this->patchJson($this->toPublication(), ['relationStatus' => 'notPublished', 'vorDoi' => 'https://doi.org/10.1234/moss'])->assertOk()->assertJsonPath('data.vorDoi', null);

        $this->getJson($this->to('wizard'))->assertOk()->assertJsonPath('data.problems', []);
        $this->postJson($this->to('submit'))->assertOk()->assertJsonPath('data.isDraft', false)->assertJsonPath('data.stage', 'production');
    }

    public function test_s2_a_link_stands_for_the_text_but_not_for_another_component_that_the_server_requires(): void
    {
        $this->submission = Submission::findOrFail($this->as($this->author)->postJson($this->url('submissions'), [
            'locale' => 'en', 'title' => ['en' => 'On moss'], 'sectionId' => $this->server->sections()->firstOrFail()->id, 'submissionRequirements' => true, 'privacyConsent' => true,
        ])->assertCreated()->json('data.id'));
        $missing = fn () => $this->getJson($this->to('wizard'))->assertOk()->collect('data.problems')->where('property', 'galleys')->pluck('message')->all();

        $this->postJson($this->toPublication('galleys'), ['label' => 'Repository', 'locale' => 'en', 'remoteUrl' => 'https://example.org/moss'])->assertCreated();
        $this->assertSame([], $missing());

        $dataSet = $this->server->genres()->where('supplementary', 1)->orderBy('genre_id')->first();
        $dataSet->update(['required' => true]);
        $this->assertSame(["You must upload at least one {$dataSet->name} file."], $missing());
    }

    public function test_s2_a_preprint_begins_with_the_licence_of_the_server_and_keeps_it(): void
    {
        $this->server->update(['license_url' => 'https://example.org/licence']);
        $this->submission = Submission::findOrFail($this->as($this->author)->postJson($this->url('submissions'), [
            'locale' => 'en', 'title' => ['en' => 'On moss'], 'sectionId' => $this->server->sections()->firstOrFail()->id, 'submissionRequirements' => true, 'privacyConsent' => true,
        ])->assertCreated()->json('data.id'));
        $this->server->update(['license_url' => 'https://example.org/another']);

        $this->getJson($this->toPublication())->assertJsonPath('data.licenseUrl', 'https://example.org/licence');
        $this->assertNotContains('licenseUrl', $this->getJson($this->to('wizard'))->assertOk()->json('data.problems.*.property'));

        // One from before has none. Its author is asked, whatever the server has.
        $this->patchJson($this->toPublication(), ['licenseUrl' => null])->assertOk();
        $this->assertContains('licenseUrl', $this->getJson($this->to('wizard'))->assertOk()->json('data.problems.*.property'));
    }

    public function test_s3_there_is_no_review_no_copyediting_and_no_issue(): void
    {
        $this->as($this->manager);

        foreach (['reviewRounds', 'reviewAssignments', 'reviewerCandidates'] as $path) {
            $this->getJson($this->to($path))->assertNotFound();
        }

        $this->getJson($this->url('issues'))->assertNotFound();
        $this->getJson($this->url('reviewForms'))->assertNotFound();
        $decisions = $this->getJson($this->to('possibleDecisions'))->assertOk()->json('data.*.type');
        $this->assertSame(['initialDecline'], array_values(array_filter($decisions)));
        $this->assertSame(
            ['assigned', 'active', 'needsEditor', 'production', 'scheduled', 'published', 'declined'],
            $this->getJson($this->url('submissionViews'))->assertOk()->json('data.*.view'),
        );
        $this->assertSame(
            ['active', 'incomplete', 'scheduled', 'published', 'declined'],
            $this->as($this->author)->getJson($this->url('me/submissionViews'))->assertOk()->json('data.*.view'),
        );
    }

    public function test_what_has_been_posted_is_unposted_first(): void
    {
        $this->publication()->forceFill(['status' => PublicationStatus::Published])->save();

        $this->as($this->manager)->deleteJson($this->to())->assertConflict()->assertJsonPath('detail', 'A version of the preprint has been posted or is scheduled for posting. Unpost it first.');
    }

    public function test_s6_a_moderator_declines_and_takes_it_back(): void
    {
        $this->as($this->editor)->decide(DecisionType::InitialDecline)->assertCreated();
        $this->getJson($this->to())->assertJsonPath('data.status', 'declined');
        $this->decide(DecisionType::RevertInitialDecline)->assertCreated();
        $this->getJson($this->to())->assertJsonPath('data.status', 'queued')->assertJsonPath('data.stage', 'production');
    }
}
