<?php

namespace Tests\Feature\Review;

use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Enums\ReviewFormElementType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\ReviewerRecommendation;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\ReviewFormElement;

/** Review forms and recommendations of the journal. */
final class ReviewSetupApiTest extends ReviewTestCase
{
    private string $forms;

    private string $recommendations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->journal->update(['supported_form_locales' => ['en', 'fr_CA']]);
        $this->forms = "{$this->urlOfJournal()}/reviewForms";
        $this->recommendations = "{$this->urlOfJournal()}/reviewerRecommendations";
        $this->actAs($this->userWithRole(Role::Manager, $this->journal));
    }

    public function test_a_form_with_questions(): void
    {
        $this->postJson($this->forms, ['description' => ['en' => 'x']])->assertJsonValidationErrors('title');
        $id = $this->postJson($this->forms, ['title' => ['en' => 'Methods'], 'description' => ['en' => '<p>Help</p>']])->assertCreated()
            ->assertJsonPath('data.isActive', false)->assertJsonPath('data.reviews', ['open' => 0, 'completed' => 0])
            ->assertJsonPath('data.can', ['activate' => true, 'copy' => true, 'update' => true, 'delete' => true])->json('data.id');
        $elements = "$this->forms/$id/elements";

        $this->postJson($elements, ['type' => 'dropdown', 'question' => ['en' => 'Which?']])->assertJsonValidationErrors('options');
        $this->postJson($elements, ['type' => 'dropdown', 'question' => ['en' => 'Which?'], 'options' => [['fr_CA' => 'Un']]])->assertJsonValidationErrors('options.0.en');
        $this->postJson($elements, ['type' => 'song', 'question' => ['en' => 'Which?']])->assertJsonValidationErrors('type');
        $first = $this->postJson($elements, ['type' => 'textarea', 'question' => ['en' => 'Why?'], 'isRequired' => true])->assertCreated()
            ->assertJsonPath('data.isRequired', true)->assertJsonPath('data.isForAuthor', true)->assertJsonPath('data.options', null)->json('data.id');
        $options = [['en' => 'One', 'fr_CA' => 'Un'], ['en' => 'Two'], ['en' => 'Three', 'fr_CA' => 'Trois']];
        $second = $this->postJson($elements, ['type' => 'checkboxes', 'question' => ['en' => 'Which?'], 'options' => $options, 'isForAuthor' => false])
            ->assertCreated()->assertJsonPath('data.isForAuthor', false)->json('data.id');

        // The translation of the third option is not taken for that of the second.
        $this->assertSame('Trois', $this->getJson("$elements/$second")->assertOk()->json('data.options.2.fr_CA'));
        $this->patchJson("$elements/$second", ['options' => [['en' => 'Three']]])->assertOk()->assertJsonPath('data.options', [['en' => 'Three']])->assertJsonPath('data.question.en', 'Which?');
        $this->patchJson("$elements/$second", ['options' => []])->assertJsonValidationErrors('options');
        $this->patchJson("$elements/$second", ['type' => 'text'])->assertOk()->assertJsonPath('data.options', null);
        $this->patchJson("$elements/$first", ['type' => 'radioButtons'])->assertJsonValidationErrors('options');

        $this->putJson("$elements/order", ['elementIds' => [$second]])->assertNoContent();
        $this->getJson($elements)->assertJsonPath('data.*.id', [$second, $first]);
        $this->putJson("$elements/order", ['elementIds' => [ReviewFormElement::factory()->create()->id]])->assertConflict()->assertJsonPath('code', 'list_changed');
        $this->deleteJson("$elements/$first")->assertNoContent();
        $this->getJson($elements)->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("$this->forms/$id")->assertNoContent();
        $this->assertNull(ReviewForm::find($id));
    }

    public function test_a_form_that_reviewers_have_can_only_be_switched_off(): void
    {
        $question = ReviewFormElement::factory()->for(ReviewForm::factory()->create(['assoc_id' => $this->journal->id, 'is_active' => true]))->create();
        $url = "$this->forms/$question->review_form_id";
        $declined = $this->review(['review_form_id' => $question->review_form_id, 'declined' => true]);
        $this->getJson($url)->assertJsonPath('data.can.update', true);
        $this->accepted(['review_form_id' => $question->review_form_id]);

        $this->getJson($url)->assertJsonPath('data.reviews', ['open' => 1, 'completed' => 0])
            ->assertJsonPath('data.can', ['activate' => true, 'copy' => true, 'update' => false, 'delete' => false]);
        $this->patchJson($url, ['title' => ['en' => 'Other']])->assertConflict()->assertJsonPath('code', 'form_in_use');
        $this->patchJson("$url/elements/$question->id", ['question' => ['en' => 'Other']])->assertConflict();
        $this->postJson("$url/elements", ['type' => 'text', 'question' => ['en' => 'New']])->assertConflict();
        $this->deleteJson("$url/elements/$question->id")->assertConflict();
        $this->putJson("$url/elements/order", ['elementIds' => [$question->id]])->assertConflict();
        $this->deleteJson($url)->assertConflict();
        $this->patchJson($url, ['isActive' => false])->assertOk()->assertJsonPath('data.isActive', false);

        $copy = $this->postJson("$url/copies")->assertCreated()->assertJsonPath('data.isActive', false)->assertJsonPath('data.can.update', true)->json('data.id');
        $this->assertSame((string) $question->question, $this->getJson("$this->forms/$copy/elements")->json('data.0.question.en'));
        $this->putJson("$this->forms/order", ['reviewFormIds' => [$copy]])->assertNoContent();
        $this->getJson($this->forms)->assertJsonPath('data.0.id', $copy);

        $declined->reviewForm->reviewAssignments()->where('declined', 0)->delete();
        $this->deleteJson($url)->assertNoContent();
        $this->assertNull($declined->refresh()->review_form_id);
    }

    public function test_recommendations(): void
    {
        $this->postJson($this->recommendations, ['title' => ['en' => 'Take it']])->assertJsonValidationErrors('type');
        $id = $this->postJson($this->recommendations, ['title' => ['en' => 'Take it'], 'type' => 'approved'])->assertCreated()
            ->assertJsonPath('data.isActive', true)->assertJsonPath('data.can.delete', true)->json('data.id');
        $url = "$this->recommendations/$id";
        $this->patchJson($url, ['type' => 'withComments', 'title' => ['fr_CA' => 'Oui']])->assertOk()
            ->assertJsonPath('data.type', 'withComments')->assertJsonPath('data.title', ['en' => 'Take it', 'fr_CA' => 'Oui']);
        $this->submitted(['reviewer_recommendation_id' => $id]);

        $this->patchJson($url, ['title' => ['en' => 'Refuse it']])->assertConflict()->assertJsonPath('code', 'recommendation_in_use');
        $this->deleteJson($url)->assertConflict();
        $this->patchJson($url, ['isActive' => false, 'title' => ['en' => 'Take it']])->assertOk()->assertJsonPath('data.isActive', false)->assertJsonPath('data.can.update', false);

        $unused = ReviewerRecommendation::factory()->create(['context_id' => $this->journal->id]);
        $this->deleteJson("$this->recommendations/$unused->id")->assertNoContent();
    }

    public function test_the_lists_need_no_more_queries_when_they_are_longer(): void
    {
        $form = ReviewForm::factory()->create(['assoc_id' => $this->journal->id]);
        ReviewerRecommendation::factory()->create(['context_id' => $this->journal->id]);
        ReviewFormElement::factory()->for($form)->create();

        $this->assertSameQueries($this->forms, fn () => ReviewForm::factory()->count(3)->create(['assoc_id' => $this->journal->id]));
        $this->assertSameQueries("$this->forms/$form->id/elements", fn () => ReviewFormElement::factory()->count(3)->for($form)->choice(ReviewFormElementType::Dropdown, 'A')->create());
        $this->assertSameQueries($this->recommendations, fn () => ReviewerRecommendation::factory()->count(3)->create(['context_id' => $this->journal->id]));
    }

    /** @return array<string, array{Role, int, int}> role, status of reading, status of writing */
    public static function people(): array
    {
        return [
            'editor' => [Role::SectionEditor, 200, 403],
            'assistant' => [Role::Assistant, 200, 403],
            'author' => [Role::Author, 403, 403],
            'reviewer' => [Role::Reviewer, 403, 403],
        ];
    }

    #[DataProvider('people')]
    public function test_only_managers_change_the_setup(Role $role, int $read, int $write): void
    {
        $question = ReviewFormElement::factory()->for(ReviewForm::factory()->create(['assoc_id' => $this->journal->id]))->create();
        $recommendation = ReviewerRecommendation::factory()->create(['context_id' => $this->journal->id]);
        $this->actAs($this->userWithRole($role, $this->journal));

        foreach ([$this->forms, "$this->forms/$question->review_form_id/elements", $this->recommendations] as $url) {
            $this->getJson($url)->assertStatus($read);
            $this->postJson($url, [])->assertStatus($write);
        }

        $this->patchJson("$this->forms/$question->review_form_id", [])->assertStatus($write);
        $this->postJson("$this->forms/$question->review_form_id/copies")->assertStatus($write);
        $this->deleteJson("$this->forms/$question->review_form_id/elements/$question->id")->assertStatus($write);
        $this->patchJson("$this->recommendations/$recommendation->id", ['isActive' => false])->assertStatus($write);
        $this->deleteJson("$this->recommendations/$recommendation->id")->assertStatus($write);
    }

    public function test_the_setup_of_other_journals_is_not_found(): void
    {
        $question = ReviewFormElement::factory()->create();
        $own = ReviewForm::factory()->create(['assoc_id' => $this->journal->id]);

        $this->getJson("$this->forms/$question->review_form_id")->assertNotFound();
        $this->deleteJson("$this->forms/$question->review_form_id")->assertNotFound();
        $this->getJson("$this->forms/$own->id/elements/$question->id")->assertNotFound();
        $this->putJson("$this->forms/order", ['reviewFormIds' => [$question->review_form_id]])->assertConflict()->assertJsonPath('code', 'list_changed');
        $this->patchJson("$this->recommendations/".ReviewerRecommendation::factory()->create()->id, ['isActive' => false])->assertNotFound();
    }
}
