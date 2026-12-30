<?php

namespace Tests\Feature\Plugins;

use App\Enums\WorkType;
use App\Models\Chapter;
use App\Models\IdentificationCode;
use App\Models\PublicationFormat;
use Pkp\Core\Context\ContextIdentity;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\Publication;
use Tests\ShelvesBooks;
use Tests\TestCase;

/** What a citation of a book has beside that of every work. */
final class CitationStylesTest extends TestCase
{
    use ShelvesBooks;

    private Publication $book;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enablePlugin('citation-styles', $this->press);
        $series = $this->series('bogs', ['prefix' => ['en' => 'The'], 'title' => ['en' => 'Bogs'], 'subtitle' => ['en' => 'Wet and Green'], 'online_issn' => '2049-3630']);
        $this->book = $this->book('Peat', '2026-05-01', $series)->currentPublication;
        $this->book->update(['series_position' => '3']);
        $format = PublicationFormat::create(['publication_id' => $this->book->id, 'name' => ['en' => 'PDF'], 'is_available' => true, 'is_approved' => true, 'seq' => 1]);
        IdentificationCode::create(['publication_format_id' => $format->id, 'code' => '15', 'value' => '978-3-16-148410-0']);
        $editor = ContributorRole::factory()->create(['context_id' => $this->press->id, 'contributor_role_identifier' => ContributorRoleType::Editor]);
        Contributor::factory()->for($this->book)->create(['given_name' => ['en' => 'Ambrose'], 'family_name' => ['en' => 'Vexley']])->roles()->attach($editor);
        $this->guest();
    }

    public function test_the_press_publishes_and_the_place_in_a_series_is_no_volume(): void
    {
        $citation = $this->get("/moss/en/citationstylelanguage/get/apa?submissionId={$this->book->submission_id}&return=json")->assertOk()->json('content');
        $this->assertStringContainsString('Vexley, A. (Ed.). (2026). <i>Peat</i>. Moss Press.', $citation);
        $this->assertStringNotContainsString('Vol', $citation);

        $citation = $this->get("/moss/en/citationstylelanguage/get/chicago-author-date?submissionId={$this->book->submission_id}&return=json")->assertOk()->json('content');
        $this->assertStringContainsString('The Bogs: Wet and Green 3', $citation);
    }

    public function test_reference_managers_learn_the_series_and_the_isbn(): void
    {
        $query = "submissionId={$this->book->submission_id}";

        $this->get("/moss/en/citationstylelanguage/download/ris?$query")->assertOk()->assertSeeInOrder([
            "TY  - BOOK\r\n", "TI  - Peat\r\n", "A3  - Vexley, Ambrose\r\n", "PB  - Moss Press\r\n", "T3  - The Bogs: Wet and Green\r\n", "M1  - 3\r\n", "SN  - 9783161484100\r\n", "SN  - 2049-3630\r\n", 'ER  - ',
        ], false);
        $this->get("/moss/en/citationstylelanguage/download/bibtex?$query")->assertOk()->assertSeeInOrder([
            '@book{', 'editor = {Vexley, Ambrose}', 'publisher = {Moss Press}', 'series = {The Bogs: Wet and Green}', 'volume = {3}', 'isbn = {9783161484100}',
        ], false);
    }

    /** With those who wrote it, and those who edited the book. */
    public function test_a_chapter_is_cited_by_itself(): void
    {
        $author = Contributor::factory()->for($this->book)->create(['given_name' => ['en' => 'Ada'], 'family_name' => ['en' => 'Lovelace']]);
        $author->roles()->attach(ContributorRole::factory()->create(['context_id' => $this->press->id, 'contributor_role_identifier' => ContributorRoleType::Author]));
        $chapter = Chapter::create(['publication_id' => $this->book->id, 'title' => ['en' => 'Liverworts'], 'seq' => 1, 'pages' => '7-19', 'has_page' => true]);
        $chapter->setAuthors([$author->id]);
        $this->book->submission->update(['work_type' => WorkType::EditedVolume]);
        $query = "submissionId={$this->book->submission_id}&publicationId={$this->book->id}&chapterId=$chapter->id";

        // The page has the usual citation, and links to the others.
        $this->get("/moss/en/catalog/book/{$this->book->submission_id}/chapter/$chapter->id")->assertOk()
            ->assertSee('Liverworts. In A. Vexley (Ed.)', false)->assertSee(e($query), false);
        $citation = $this->get("/moss/en/citationstylelanguage/get/apa?$query&return=json")->assertOk()->json('content');
        $this->assertStringContainsString('Lovelace, A. (2026). Liverworts. In A. Vexley (Ed.), <i>Peat</i>', $citation);
        $this->assertStringContainsString("/catalog/book/{$this->book->submission_id}/chapter/$chapter->id", $citation);

        $this->get("/moss/en/citationstylelanguage/download/ris?$query")->assertOk()->assertSeeInOrder([
            "TY  - CHAP\r\n", "AU  - Lovelace, Ada\r\n", "TI  - Liverworts\r\n", "A2  - Vexley, Ambrose\r\n", "T2  - Peat\r\n", "SP  - 7-19\r\n", 'ER  - ',
        ], false);
        $this->get("/moss/en/citationstylelanguage/download/bibtex?$query")->assertOk()->assertSeeInOrder([
            '@incollection{', 'author = {Lovelace, Ada}', 'booktitle = {Peat}', 'editor = {Vexley, Ambrose}', 'pages = {7--19}',
        ], false);

        // One that readers cannot open cannot be cited either.
        $chapter->update(['has_page' => false]);
        $this->get("/moss/en/citationstylelanguage/get/apa?$query")->assertNotFound();
    }

    public function test_the_place_is_that_of_the_press(): void
    {
        $settings = $this->enablePlugin('citation-styles', $this->press, ['publisher_location' => 'Turku']);
        $address = "/moss/en/citationstylelanguage/download/ris?submissionId={$this->book->submission_id}";

        // It was published before version 3.6, when nobody noted the place.
        $this->book->update(['journal_primary_locale' => null]);
        $this->get($address)->assertOk()->assertSee("PP  - Turku\r\n", false);
        $this->press->update(['location' => 'Oulu']);
        $this->get($address)->assertOk()->assertSee("PP  - Oulu\r\n", false);

        app(ContextIdentity::class)->giveTo($this->book, $this->press);
        $this->book->save();
        $this->press->update(['location' => 'Vaasa']);
        $this->get($address)->assertOk()->assertSee("PP  - Oulu\r\n", false);
        $this->assertSame('Oulu', $this->book->refresh()->publisher_location);

        $this->press->update(['location' => null]);
        app(ContextIdentity::class)->giveTo($this->book->fill(['journal_primary_locale' => null]), $this->press);
        $this->assertSame('Turku', $this->book->publisher_location);
        $this->assertSame('Turku', $settings->get('publisher_location'));
    }
}
