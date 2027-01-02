<?php

namespace Tests\Feature;

use App\Enums\SalesType;
use App\Files\Terms;
use App\Models\IdentificationCode;
use App\Models\PublicationFormat;
use App\Publications\ContentsOfVersion;
use Pkp\Core\Actions\Publications\CreateVersion;
use Pkp\Core\Actions\Publications\PublishPublication;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\SubmissionFile;
use Tests\ShelvesBooks;
use Tests\TestCase;

/** What the page of a book tells search engines. */
final class BookHeadTest extends TestCase
{
    use ShelvesBooks;

    public function test_google_scholar_and_dublin_core(): void
    {
        $series = $this->series('bogs', ['online_issn' => '2049-3630']);
        $book = $this->book('On <i>moss</i>', '2026-05-01', $series)->currentPublication;
        $book->update(['abstract' => ['en' => '<p>Green &amp; soft.</p>'], 'type' => ['en' => 'Atlas']]);
        Contributor::factory()->for($book)->create(['given_name' => ['en' => 'Ambrose'], 'family_name' => ['en' => 'Vexley']]);
        $format = PublicationFormat::create(['publication_id' => $book->id, 'name' => ['en' => 'PDF'], 'is_available' => true, 'is_approved' => true, 'seq' => 1]);
        IdentificationCode::create(['publication_format_id' => $format->id, 'code' => '15', 'value' => '978-3-16-148410-0']);
        $file = SubmissionFile::factory()->for($book->submission)->create(['file_stage' => FileStage::Galley, 'assoc_type' => $format->getMorphClass(), 'assoc_id' => $format->id]);
        $file->file->update(['mimetype' => 'application/pdf']);
        Terms::set($file, SalesType::OpenAccess);
        $closed = SubmissionFile::factory()->for($book->submission)->create(['file_stage' => FileStage::Galley, 'assoc_type' => $format->getMorphClass(), 'assoc_id' => $format->id, 'direct_sales_price' => '9.99']);
        $closed->file->update(['mimetype' => 'application/pdf']);
        $html = SubmissionFile::factory()->for($book->submission)->create(['file_stage' => FileStage::Galley, 'assoc_type' => $format->getMorphClass(), 'assoc_id' => $format->id]);
        $html->file->update(['mimetype' => 'text/html']);
        Terms::set($html, SalesType::OpenAccess);
        $address = "http://localhost/moss/catalog/book/$book->submission_id";

        $this->assertTags([
            'citation_title' => 'On moss', 'citation_author' => 'Ambrose Vexley', 'citation_publisher' => 'Moss Press', 'citation_publication_date' => '2026-05-01',
            'citation_isbn' => '9783161484100', 'citation_issn' => '2049-3630', 'citation_abstract' => 'Green &amp; soft.', 'citation_abstract_html_url' => $address,
            'citation_pdf_url' => "http://localhost/moss/catalog/download/$book->submission_id/$format->id/$file->submission_file_id",
            'citation_fulltext_html_url' => "http://localhost/moss/catalog/view/$book->submission_id/$format->id/$html->submission_file_id",
            'DC.Title' => 'On moss', 'DC.Creator.PersonalName' => 'Ambrose Vexley', 'DC.Type' => 'Text.Book', 'DC.Source' => 'Moss Press', 'DC.Identifier.URI' => $address,
        ], "/moss/catalog/book/$book->submission_id");
        $this->get("/moss/en/catalog/book/$book->submission_id")->assertDontSee("$format->id/$closed->submission_file_id");
    }

    public function test_only_the_current_version_has_them(): void
    {
        $first = $this->book('Moss', '2026-05-01')->currentPublication;
        $second = app(CreateVersion::class)->handle($first, null, false, $this->manager, app(ContentsOfVersion::class)->copy(...));
        app(PublishPublication::class)->handle($second, $this->manager);

        $this->guest()->get("/moss/en/catalog/book/$first->submission_id/version/$first->id")->assertOk()
            ->assertSee('<link rel="canonical" href="http://localhost/moss/en/catalog/book/'.$first->submission_id.'">', false)
            ->assertDontSee('citation_title')->assertDontSee('DC.Title');
    }

    /** @param array<string, string> $tags */
    private function assertTags(array $tags, string $address): void
    {
        $page = (string) $this->guest()->get($address)->assertOk()->getContent();

        foreach ($tags as $name => $content) {
            $this->assertMatchesRegularExpression("~<meta name=\"$name\"[^>]* content=\"".preg_quote($content).'"~', $page);
        }
    }
}
