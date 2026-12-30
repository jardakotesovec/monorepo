<?php

namespace Tests\Feature;

use Tests\TestCase;

/** What readers see of a preprint that went the whole way. */
final class WebsiteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->as($this->editor)->addGalley();
        $this->patchJson($this->toPublication(), ['relationStatus' => 'published', 'vorDoi' => 'https://doi.org/10.1234/moss'])->assertOk();
        $this->postJson($this->toPublication('publish'))->assertOk();
        $this->guest();
    }

    public function test_s7_the_page_of_a_preprint_has_its_galleys_and_its_article(): void
    {
        $galley = $this->publication()->galleys()->sole();

        $this->get("/moss/preprint/view/{$this->submission->id}")->assertOk()
            ->assertSee('Moss is green.')->assertSeeInOrder(['This preprint has been published', 'DOI of the published preprint', 'https://doi.org/10.1234/moss'])
            ->assertSee("/preprint/view/{$this->submission->id}/$galley->galley_id");
        $this->get("/moss/preprint/download/{$this->submission->id}/$galley->galley_id")->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_s7_the_lists_have_it_and_say_preprint(): void
    {
        foreach (['moss', 'moss/preprints'] as $address) {
            $this->get("/$address")->assertOk()->assertSee('On moss')->assertSee("/preprint/view/{$this->submission->id}");
        }

        $this->get('/moss/preprints/index')->assertMovedPermanently()->assertRedirect('/moss/preprints');
        $this->get('/moss/article/view/1')->assertNotFound();
    }

    public function test_s7_nobody_gets_what_was_taken_offline(): void
    {
        $galley = $this->publication()->galleys()->sole();
        $this->as($this->editor)->postJson($this->toPublication('unpublish'))->assertOk();

        $this->guest()->get("/moss/preprint/view/{$this->submission->id}")->assertNotFound();
        $this->get("/moss/preprint/download/{$this->submission->id}/$galley->galley_id")->assertNotFound();
    }
}
