<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class SectionApiTest extends TestCase
{
    public function test_a_server_begins_with_one_section_and_gets_more(): void
    {
        $first = $this->as($this->manager)->getJson($this->url('sections'))->assertOk()->assertJsonPath('data.*.path', ['preprints'])->json('data.0.id');

        $id = $this->postJson($this->url('sections'), [
            'title' => ['en' => 'Biology'], 'abbreviation' => ['en' => 'BIO'], 'path' => 'biology', 'description' => ['en' => '<p>About life.</p>'],
        ])->assertCreated()
            ->assertJson(['data' => ['isIndexed' => true, 'isInactive' => false, 'path' => 'biology', 'description' => ['en' => '<p>About life.</p>']]])
            // Nobody reviews.
            ->assertJsonMissingPath('data.reviewFormId')->assertJsonMissingPath('data.isPeerReviewed')->json('data.id');
        $this->patchJson($this->url("sections/$id"), ['hideAuthor' => true, 'abstractWordCount' => 200])->assertOk()
            ->assertJsonPath('data.hideAuthor', true)->assertJsonPath('data.abstractWordCount', 200);
        $this->putJson($this->url('sections/order'), ['sectionIds' => [$id, $first]])->assertNoContent();
        $this->as($this->author)->getJson($this->url('sections'))->assertJsonPath('data.*.id', [$id, $first])->assertJsonPath('data.0.can.update', false);
        $this->deleteJson($this->url("sections/$id"))->assertForbidden();

        $this->as($this->manager)->patchJson($this->url("sections/$first"), ['isInactive' => true])->assertOk();
        $this->patchJson($this->url("sections/$id"), ['isInactive' => true])->assertConflict()->assertJsonPath('code', 'last_active_section');
    }

    public function test_a_path_leads_to_one_section(): void
    {
        $section = ['title' => ['en' => 'Biology'], 'abbreviation' => ['en' => 'BIO']];
        $this->as($this->manager)->postJson($this->url('sections'), $section)->assertJsonValidationErrors('path');

        foreach (['preprints', 'a/b', 'a b'] as $path) {
            $this->postJson($this->url('sections'), [...$section, 'path' => $path])->assertJsonValidationErrors('path');
        }

        $id = $this->postJson($this->url('sections'), [...$section, 'path' => 'biology'])->assertCreated()->json('data.id');
        $this->patchJson($this->url("sections/$id"), ['path' => 'biology'])->assertOk();
        $stored = DB::table('section_settings')->where(['section_id' => $id, 'setting_name' => 'path']);
        $this->assertSame('biology', $stored->value('setting_value'));

        // From 3.6, which took every text. It stays until somebody changes it.
        $stored->update(['setting_value' => 'médecine']);
        $this->patchJson($this->url("sections/$id"), ['path' => 'médecine', 'hideAuthor' => true])->assertOk();
        $this->patchJson($this->url("sections/$id"), ['path' => 'médecine 2'])->assertJsonValidationErrors('path');
    }

    public function test_the_masthead_names_who_runs_the_server(): void
    {
        $this->as($this->manager)->patchJson($this->url('settings/masthead'), ['sponsoringOrganization' => 'Library of Vancouver', 'abbreviation' => ['en' => 'MP']])->assertOk()
            ->assertJsonPath('data.sponsoringOrganization', 'Library of Vancouver')->assertJsonPath('data.abbreviation.en', 'MP');
        $this->patchJson($this->url('settings/masthead'), ['onlineIssn' => '2049-3630'])->assertJsonValidationErrors('onlineIssn');
        $this->getJson($this->url('settings/review'))->assertNotFound();
        $this->getJson($this->url('settings/payments'))->assertNotFound();
    }

    public function test_nobody_subscribes_to_a_server(): void
    {
        $this->as($this->manager)->patchJson($this->url('settings/access'), ['publishingMode' => 'subscription'])->assertJsonValidationErrors('publishingMode');

        foreach (['none', 'openAccess'] as $mode) {
            $this->patchJson($this->url('settings/access'), ['publishingMode' => $mode])->assertOk()->assertJsonPath('data.publishingMode', $mode);
        }
    }

    public function test_the_patterns_of_dois_have_only_what_a_preprint_has(): void
    {
        foreach (['doiPublicationSuffixPattern', 'doiRepresentationSuffixPattern'] as $pattern) {
            // Issues are of journals.
            $this->as($this->manager)->patchJson($this->url('settings/dois'), [$pattern => '%j.v%v'])->assertJsonValidationErrors($pattern);
            $this->patchJson($this->url('settings/dois'), [$pattern => '%j.%x.%a.v%b.g%g'])->assertOk()->assertJsonPath("data.$pattern", '%j.%x.%a.v%b.g%g');
        }
    }
}
