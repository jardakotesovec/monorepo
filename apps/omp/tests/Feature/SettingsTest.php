<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Tests\TestCase;

/** What only a press can choose. That every group is read and saved is in ApplicationTest. */
final class SettingsTest extends TestCase
{
    public function test_a_press_has_settings_for_its_catalog(): void
    {
        $this->as($this->manager)->getJson($this->url('settings/appearance'))->assertOk()
            ->assertJson(['data' => ['catalogSortOption' => 'datePublished-DESC', 'coverThumbnailsMaxWidth' => 106, 'coverThumbnailsMaxHeight' => 100, 'displayFeaturedBooks' => false]]);
        $this->patchJson($this->url('settings/appearance'), ['catalogSortOption' => 'seriesPosition-ASC', 'displayNewReleases' => true, 'coverThumbnailsMaxWidth' => 200])->assertOk()
            ->assertJson(['data' => ['catalogSortOption' => 'seriesPosition-ASC', 'displayNewReleases' => true, 'coverThumbnailsMaxWidth' => 200]]);
        $this->patchJson($this->url('settings/appearance'), ['catalogSortOption' => 'size', 'coverThumbnailsMaxHeight' => 0])
            ->assertJsonValidationErrors(['catalogSortOption', 'coverThumbnailsMaxHeight']);
    }

    /** The place and the code go into the ONIX data of its books. */
    public function test_the_masthead_offers_the_codes_of_a_publisher(): void
    {
        $types = $this->as($this->manager)->getJson($this->url('settings/masthead'))->assertOk()->json('data.codeTypes');
        $this->assertContains(['code' => '01', 'name' => 'Proprietary', 'isDiscontinued' => false], $types);
        $this->assertContains(['code' => '16', 'name' => 'ISNI', 'isDiscontinued' => false], $types);
        $this->assertContains(['code' => '17', 'name' => 'PND', 'isDiscontinued' => true], $types);

        $chosen = ['publisher' => 'Moss Press', 'location' => 'Reykjavik', 'codeType' => '16', 'codeValue' => '0000 0001 2150 090X'];
        $this->patchJson($this->url('settings/masthead'), $chosen)->assertOk()->assertJson(['data' => $chosen]);
        $this->patchJson($this->url('settings/masthead'), ['codeType' => null])->assertOk()->assertJsonPath('data.codeType', null);
        // The list has no 99.
        foreach (['ISNI', '99'] as $unknown) {
            $this->patchJson($this->url('settings/masthead'), ['codeType' => $unknown])->assertJsonValidationErrors('codeType');
        }
    }

    /** An upgrade finds them there. */
    public function test_settings_are_stored_under_the_names_of_3_6(): void
    {
        $this->as($this->manager)->patchJson($this->url('settings/access'), ['restrictWorkAccess' => true])->assertOk();
        $this->patchJson($this->url('settings/dois'), ['doiFileSuffixPattern' => '%p.%m.%f'])->assertOk();
        $this->patchJson($this->url('settings/metadata'), ['thema' => 'enabled'])->assertOk();

        $this->assertSame(
            ['doiSubmissionFileSuffixPattern' => '%p.%m.%f', 'restrictMonographAccess' => '1', 'thema' => 'enable'],
            DB::table('press_settings')->whereIn('setting_name', ['restrictMonographAccess', 'doiSubmissionFileSuffixPattern', 'thema'])
                ->orderBy('setting_name')->pluck('setting_value', 'setting_name')->all(),
        );
    }

    public function test_rules_that_depend_on_other_settings(): void
    {
        $this->as($this->manager)->patchJson($this->url('settings/metadata'), ['thema' => 'requested'])->assertJsonValidationErrors('thema');
        $this->patchJson($this->url('settings/payments'), ['paymentsEnabled' => true])->assertJsonValidationErrors('currency');
        $this->patchJson($this->url('settings/payments'), ['paymentsEnabled' => true, 'currency' => 'EUR'])->assertOk()
            ->assertJsonPath('data.paymentPluginName', 'ManualPayment');
        $this->patchJson($this->url('settings/payments'), ['paymentPluginName' => 'Other'])->assertJsonValidationErrors('paymentPluginName');
        $this->assertContains('ManualPayment', $this->getJson($this->url('settings/payments'))->assertOk()->json('data.paymentMethods.*.name'));

        // Volumes are of journals. Each kind that gets DOIs needs its pattern.
        foreach (['doiPublicationSuffixPattern', 'doiChapterSuffixPattern', 'doiRepresentationSuffixPattern', 'doiFileSuffixPattern'] as $pattern) {
            $this->patchJson($this->url('settings/dois'), [$pattern => '%p.%v'])->assertJsonValidationErrors($pattern);
        }

        $chosen = ['doiSuffixType' => 'customPattern', 'enabledDoiTypes' => ['publication', 'chapter'], 'doiPublicationSuffixPattern' => '%p.%m'];
        $this->patchJson($this->url('settings/dois'), $chosen)->assertJsonValidationErrors('doiChapterSuffixPattern');
        $this->patchJson($this->url('settings/dois'), [...$chosen, 'doiChapterSuffixPattern' => '%p.%m.c%c'])->assertOk();
    }

    /** What 3.6 calls peerReviews. */
    public function test_everybody_reads_the_open_reviews_of_a_book(): void
    {
        $round = ReviewRound::factory()->for($this->submission)->create([
            'publication_id' => $this->publication()->id, 'stage_id' => WorkflowStage::Review,
        ]);
        ReviewAssignment::factory()->create([
            'review_round_id' => $round->id, 'is_review_publicly_visible' => true,
            'date_confirmed' => now(), 'date_completed' => now(), 'date_considered' => now(), 'considered' => 2,
        ]);
        $address = $this->url("publicReviews/{$this->submission->id}");
        $this->guest()->getJson($address)->assertNotFound();

        $this->publication()->update(['status' => PublicationStatus::Published, 'date_published' => now()]);
        $this->submission->update(['status' => SubmissionStatus::Published]);
        $this->getJson($address)->assertOk()->assertJsonCount(1, 'data.rounds')->assertJsonCount(1, 'data.rounds.0.reviews');
    }
}
