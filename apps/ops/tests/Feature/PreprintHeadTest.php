<?php

namespace Tests\Feature;

use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Galleys\Galley;
use Tests\TestCase;

/** What the page of a preprint tells search engines. */
final class PreprintHeadTest extends TestCase
{
    public function test_google_scholar_and_dublin_core(): void
    {
        $preprint = $this->publication();
        $preprint->update(['status' => PublicationStatus::Published, 'date_published' => '2026-05-01', 'title' => ['en' => 'On <i>moss</i>'], 'abstract' => ['en' => '<p>Green &amp; soft.</p>']]);
        Contributor::factory()->for($preprint)->create(['given_name' => ['en' => 'Ambrose'], 'family_name' => ['en' => 'Vexley']]);
        $file = SubmissionFile::factory()->for($preprint->submission)->create(['file_stage' => FileStage::Galley]);
        $file->file->update(['mimetype' => 'application/pdf']);
        $galley = Galley::create(['publication_id' => $preprint->id, 'label' => 'PDF', 'locale' => 'en', 'is_approved' => true, 'seq' => 1, 'submission_file_id' => $file->submission_file_id]);
        $address = "http://localhost/moss/preprint/view/$preprint->submission_id";

        $page = (string) $this->guest()->get("/moss/preprint/view/$preprint->submission_id")->assertOk()->getContent();

        foreach ([
            'citation_title' => 'On moss', 'citation_author' => 'Ambrose Vexley', 'citation_publisher' => 'Moss Preprints', 'citation_online_date' => '2026/05/01',
            'citation_abstract' => 'Green &amp; soft.', 'citation_abstract_html_url' => $address,
            'citation_pdf_url' => "http://localhost/moss/preprint/download/$preprint->submission_id/$galley->id",
            'DC.Title' => 'On moss', 'DC.Source' => 'Moss Preprints', 'DC.Identifier.URI' => $address,
        ] as $name => $content) {
            $this->assertMatchesRegularExpression("~<meta name=\"$name\"[^>]* content=\"".preg_quote($content).'"~', $page);
        }
    }

    public function test_only_the_current_version_has_them(): void
    {
        $first = $this->publication();
        $first->update(['status' => PublicationStatus::Published, 'date_published' => '2026-05-01', 'version_stage' => 'AO', 'version_major' => 1, 'version_minor' => 0]);
        $second = Publication::factory()->for($first->submission)->create(['status' => PublicationStatus::Published, 'date_published' => '2026-05-02', 'section_id' => $first->section_id, 'version_stage' => 'AO', 'version_major' => 2, 'version_minor' => 0]);
        $first->submission->update(['current_publication_id' => $second->id]);

        $this->guest()->get("/moss/en/preprint/view/$first->submission_id/version/$first->id")->assertOk()
            ->assertSee('<link rel="canonical" href="http://localhost/moss/en/preprint/view/'.$first->submission_id.'">', false)
            ->assertDontSee('citation_title')->assertDontSee('DC.Title');
    }
}
