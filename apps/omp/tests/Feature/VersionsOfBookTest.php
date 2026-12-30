<?php

namespace Tests\Feature;

use App\Enums\WorkType;
use App\Models\PublicationFormat;
use Pkp\Core\Actions\Publications\PublishDuePublications;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Tests\TestCase;

/** What the versions of a book keep, when they go online, and what is written into them then. */
final class VersionsOfBookTest extends TestCase
{
    private const array VERSION = ['versionStage' => 'versionOfRecord', 'isMinor' => false];

    protected function setUp(): void
    {
        parent::setUp();
        $this->submission->update(['stage_id' => WorkflowStage::Production]);
        $this->publication()->update(['abstract' => ['en' => '<p>Moss is green.</p>']]);
        $this->as($this->manager);
    }

    public function test_a_third_version_keeps_what_the_book_trade_knows_and_the_addresses_of_chapters(): void
    {
        $chapter = $this->addChapter('Moss');
        $chapter->update(['publisher_id' => 'moss-1']);
        $format = $this->addFormat('Hardback');
        $format->update(['entry_key' => 'BB', 'publisher_id' => 'moss-hb', 'product_composition_code' => '00', 'imprint' => 'Moss Books', 'weight' => '450', 'weight_unit_code' => 'gr']);
        $format->identificationCodes()->createMany([['code' => '15', 'value' => '978-951-98548-9-2'], ['code' => '02', 'value' => '951-98548-9-4']]);
        $format->publicationDates()->create(['role' => '01', 'date_format' => '20', 'date' => 'April 2027']);
        $format->salesRights()->create(['type' => '01', 'row_setting' => true, 'countries_included' => ['CA', 'US']]);
        $format->markets()->create(['countries_included' => ['CA'], 'market_date_role' => '01', 'market_date_format' => '00', 'market_date' => '20270401', 'price' => '40', 'currency_code' => 'CAD', 'price_type_code' => '02']);

        $third = $this->newVersion($this->newVersion($this->publication()));

        $this->assertSame([$chapter->id, 'moss-1'], [$third->chapters()->sole()->source_chapter_id, $third->chapters()->sole()->publisher_id]);
        $copy = $third->publicationFormats()->sole();
        $this->assertSame(['BB', 'moss-hb'], [$copy->entry_key, $copy->publisher_id]);
        $this->assertSame($format->fresh()->only(PublicationFormat::PRODUCT_COLUMNS), $copy->only(PublicationFormat::PRODUCT_COLUMNS));
        $this->assertSame(['978-951-98548-9-2', '951-98548-9-4'], $copy->identificationCodes->pluck('value')->all());

        foreach (PublicationFormat::PRODUCT_PARTS as $part) {
            $describe = fn (PublicationFormat $format) => $format->$part->map(fn ($row) => array_diff_key($row->getAttributes(), [$row->getKeyName() => 0, 'publication_format_id' => 0]))->all();
            $this->assertNotEmpty($describe($copy));
            $this->assertEquals($describe($format->fresh()), $describe($copy), $part);
        }
    }

    public function test_a_book_with_a_date_in_the_future_goes_online_on_that_day(): void
    {
        $this->travelTo('2027-05-10 12:00');
        $this->publication()->update(['date_published' => '2027-06-01']);
        $this->getJson($this->toPublication('publishing'))->assertOk()->assertJsonPath('data.outcome', 'scheduled')
            ->assertJsonPath('data.message', fn (string $message) => str_contains($message, '2027') && str_contains($message, 'June'));
        $this->postJson($this->toPublication('publish'), self::VERSION)->assertOk()->assertJsonPath('data.status', 'scheduled');
        $this->guest()->get("/moss/catalog/book/{$this->submission->id}")->assertNotFound();

        // It would wait for ever without its date.
        $this->as($this->manager)->patchJson($this->toPublication(), ['publicationDate' => null])->assertJsonValidationErrors('publicationDate');
        $this->patchJson($this->toPublication(), ['publicationDate' => '2027-06-02'])->assertOk();

        $this->getJson($this->url('submissions?view=scheduled'))->assertOk()
            ->assertJsonPath('data.0.notices.0', fn (array $notice) => $notice['code'] === 'scheduled' && str_contains($notice['text'], '2027'));

        $this->travelTo('2027-06-01 12:00');
        $this->publishDue();
        $this->assertSame(PublicationStatus::Scheduled, $this->publication()->status);

        $this->travelTo('2027-06-02 00:30');
        $this->publishDue();
        $this->assertSame([PublicationStatus::Published, '2027-06-02'], [$this->publication()->status, $this->publication()->date_published->toDateString()]);
        $this->guest()->get("/moss/catalog/book/{$this->submission->id}")->assertOk();
    }

    public function test_a_list_can_have_several_books_that_wait(): void
    {
        $this->travelTo('2027-05-10 12:00');
        $second = Submission::factory()->create(['context_id' => $this->press->id, 'stage_id' => WorkflowStage::Production]);

        foreach ([$this->submission, $second] as $submission) {
            $publication = $submission->currentPublication()->first();
            $publication->update(['title' => ['en' => 'Moss'], 'abstract' => ['en' => 'Green'], 'date_published' => '2027-06-01']);
            $this->postJson($this->url("submissions/$submission->id/publications/$publication->id/publish"), self::VERSION)->assertOk()->assertJsonPath('data.status', 'scheduled');
        }

        $this->getJson($this->url('submissions?view=scheduled'))->assertOk()->assertJsonCount(2, 'data.*.notices.0.text');
    }

    public function test_the_version_before_stays_online_until_the_new_one_is_due(): void
    {
        $this->travelTo('2027-05-10 12:00');
        $this->postJson($this->toPublication('publish'), self::VERSION)->assertOk();
        $first = $this->publication();
        $second = Publication::find($this->postJson($this->toPublication('versions'), self::VERSION)->assertCreated()->json('data.id'));
        $second->update(['date_published' => '2027-06-01']);
        $this->postJson($this->to("publications/$second->id/publish"))->assertOk()->assertJsonPath('data.status', 'scheduled');
        $this->assertSame($first->id, $this->publication()->id);

        // It can be taken back and scheduled again.
        $this->postJson($this->to("publications/$second->id/unpublish"))->assertOk()->assertJsonPath('data.status', 'queued');
        $this->postJson($this->to("publications/$second->id/publish"))->assertOk()->assertJsonPath('data.status', 'scheduled');

        $this->travelTo('2027-06-01 12:00');
        $this->publishDue();
        $this->assertSame($second->id, $this->publication()->id);
        $this->assertSame(PublicationStatus::Published, $second->refresh()->status);
    }

    public function test_a_book_of_today_or_earlier_goes_online_at_once(): void
    {
        $this->publication()->update(['date_published' => today()]);
        $this->postJson($this->toPublication('publish'), self::VERSION)->assertOk()->assertJsonPath('data.status', 'published');
    }

    public function test_the_chapters_of_an_edited_volume_get_a_licence_when_it_is_published(): void
    {
        $this->submission->update(['work_type' => WorkType::EditedVolume]);
        $own = $this->addChapter('Moss');
        $own->update(['license_url' => 'https://example.org/own']);
        $other = $this->addChapter('Liverworts');
        $this->submission->stageAssignments()->where('user_id', $this->author->id)->update(['can_change_metadata' => true]);
        $this->as($this->author)->patchJson($this->toPublication(), ['chapterLicenseUrl' => 'https://example.org/mine'])->assertUnprocessable();
        $this->as($this->manager)->patchJson($this->toPublication(), ['chapterLicenseUrl' => 'no address'])->assertUnprocessable();
        $this->patchJson($this->toPublication(), ['licenseUrl' => 'https://example.org/book', 'chapterLicenseUrl' => 'https://example.org/chapters'])
            ->assertOk()->assertJsonPath('data.chapterLicenseUrl', 'https://example.org/chapters');

        $this->postJson($this->toPublication('publish'), self::VERSION)->assertOk();

        $this->assertSame(['https://example.org/own', 'https://example.org/chapters'], [$own->refresh()->license_url, $other->refresh()->license_url]);
    }

    public function test_without_a_licence_for_chapters_they_get_that_of_the_book(): void
    {
        $chapter = $this->addChapter('Moss');
        $this->publication()->update(['license_url' => 'https://example.org/book']);

        // A book by one author has one licence.
        $this->postJson($this->toPublication('publish'), self::VERSION)->assertOk();
        $this->assertNull($chapter->refresh()->license_url);

        $this->postJson($this->toPublication('unpublish'))->assertOk();
        $this->submission->update(['work_type' => WorkType::EditedVolume]);
        $this->postJson($this->toPublication('publish'))->assertOk();
        $this->assertSame('https://example.org/book', $chapter->refresh()->license_url);
        $this->assertSame('https://example.org/book', $this->publication()->chapter_license_url);
    }

    public function test_a_published_book_keeps_the_publisher_of_that_day(): void
    {
        $this->press->update(['doi_versioning' => true, 'publisher' => 'Moss Press', 'location' => 'Turku', 'code_type' => '01', 'code_value' => 'MP']);
        $this->postJson($this->toPublication('publish'), self::VERSION)->assertOk();
        $this->press->update(['publisher' => 'Lichen Press', 'location' => 'Oulu', 'code_type' => '02', 'code_value' => 'LP']);
        $publisher = fn (Publication $version) => [$version->publisher, $version->publisher_location, $version->code_type, $version->code_value];

        $this->assertSame(['Moss Press', 'Turku', '01', 'MP'], $publisher($this->publication()));
        $this->getJson($this->toPublication())->assertJsonPath('data.codeTypeName', 'Proprietary');
        $this->patchJson($this->toPublication(), ['codeValue' => 'other'])->assertUnprocessable();

        // A new version gets that of the day on which it is published itself.
        $second = $this->newVersion($this->publication());
        $this->assertSame([null, null, null, null], $publisher($second));
        $this->postJson($this->to("publications/$second->id/publish"))->assertOk();
        $this->assertSame(['Lichen Press', 'Oulu', '02', 'LP'], $publisher($second->refresh()));
    }

    public function test_a_book_without_a_format_for_readers_can_be_published_with_a_warning(): void
    {
        $half = $this->addFormat('<b>EPUB</b>', false);
        $half->update(['is_approved' => true]);

        $warnings = $this->getJson($this->toPublication('publishing'))->assertOk()->assertJsonPath('data.can.publish', true)->assertJsonCount(2, 'data.warnings')->json('data.warnings');
        $this->assertStringContainsString('&lt;b&gt;EPUB&lt;/b&gt;', $warnings[1]['message']);

        $this->patchJson($this->toPublication("publicationFormats/$half->id"), ['isAvailable' => true])->assertOk();
        $this->getJson($this->toPublication('publishing'))->assertOk()->assertJsonPath('data.warnings', []);

        // Who hides it here means it, so it is not half available again.
        $this->patchJson($this->toPublication("publicationFormats/$half->id"), ['isAvailable' => false])->assertOk();
        $this->getJson($this->toPublication('publishing'))->assertOk()->assertJsonCount(1, 'data.warnings');
    }

    private function publishDue(): void
    {
        $this->app->call([$this->app->make(PublishDuePublications::class), 'handle']);
    }

    private function newVersion(Publication $source): Publication
    {
        return Publication::find($this->postJson($this->to("publications/$source->id/versions"), self::VERSION)->assertCreated()->json('data.id'));
    }
}
