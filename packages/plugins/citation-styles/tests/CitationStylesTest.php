<?php

namespace CitationStyles\Tests;

use CitationStyles\Styles;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;

/** What is the same for every kind of work. The rest is in tests/Feature/Plugins/CitationStylesTest.php of each application. */
final class CitationStylesTest extends TestCase
{
    use RefreshDatabase;

    private Context $context;

    private Publication $work;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->context = Context::factory()->create(['path' => 'moss', 'name' => ['en' => 'Moss']]);
        $this->enablePlugin('citation-styles', $this->context);

        $submission = Submission::factory()->for($this->context, 'context')->create(['status' => SubmissionStatus::Published]);
        $this->work = $submission->currentPublication()->firstOrFail();
        $this->work->update(['title' => ['en' => 'Peat & Sphagnum'], 'status' => PublicationStatus::Published, 'date_published' => '2026-01-05']);
        // With another version, so that what nobody has loaded is a mistake here, as it is on a real website.
        Publication::factory()->for($submission)->create(['status' => PublicationStatus::Queued]);
        $role = ContributorRole::query()->firstWhere(['context_id' => $this->context->id, 'contributor_role_identifier' => ContributorRoleType::Author])
            ?? ContributorRole::factory()->create(['context_id' => $this->context->id, 'contributor_role_identifier' => ContributorRoleType::Author]);
        Contributor::factory()->for($this->work)->create(['given_name' => ['en' => 'Ambrose'], 'family_name' => ['en' => 'Vexley']])->roles()->attach($role);
    }

    public function test_the_page_of_a_work_has_its_citation_in_every_style(): void
    {
        $id = $this->work->submission_id;
        $this->get('/moss/en/'.ApplicationDefinition::current()->workPath()."/$id")->assertOk()->assertSee('citationstylelanguage/get/apa', false);

        foreach (array_keys(Styles::LABELS) as $style) {
            $citation = $this->get("/moss/en/citationstylelanguage/get/$style?submissionId=$id&return=json")->assertOk()->json('content');
            $this->assertStringContainsStringIgnoringCase('Vexley', $citation, $style);
            $this->assertStringContainsStringIgnoringCase('Sphagnum', $citation, $style);
        }

        $this->get("/moss/en/citationstylelanguage/get/apa?submissionId=$id")->assertOk()->assertSee('How to Cite')->assertSee('Moss');
    }

    public function test_reference_managers_get_files(): void
    {
        $query = "submissionId={$this->work->submission_id}";

        $this->get("/moss/en/citationstylelanguage/download/ris?$query")->assertOk()
            ->assertSeeInOrder(['TY  - ', "AU  - Vexley, Ambrose\r\n", "TI  - Peat & Sphagnum\r\n", "PY  - 2026\r\n", 'ER  - '], false);
        $this->get("/moss/en/citationstylelanguage/download/bibtex?$query")->assertOk()
            ->assertSeeInOrder(['title = {Peat \& Sphagnum}', 'author = {Vexley, Ambrose}', '{Moss}', 'year = {2026}'], false);

        // A long title ends with a word.
        $this->work->update(['title' => ['en' => str_repeat('a', 59).' bog']]);
        $this->get("/moss/en/citationstylelanguage/download/ris?$query")->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="'.str_repeat('a', 59).'.ris"');
    }
}
