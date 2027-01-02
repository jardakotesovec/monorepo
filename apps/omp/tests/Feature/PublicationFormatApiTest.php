<?php

namespace Tests\Feature;

use App\Enums\FormatEvent;
use App\Files\Terms;
use App\Models\Chapter;
use App\Models\PublicationFormat;
use PHPUnit\Framework\Attributes\TestWith;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\SubmissionFile;
use Tests\TestCase;

final class PublicationFormatApiTest extends TestCase
{
    public function test_p5_formats_are_added_changed_ordered_and_deleted(): void
    {
        $this->as($this->editor);
        $pdf = $this->postJson($this->toPublication('publicationFormats'), ['name' => ['en' => 'PDF'], 'isPhysical' => false, 'urlPath' => 'pdf'])
            ->assertCreated()
            ->assertJsonPath('data.isAvailable', false)
            ->assertJsonPath('data.files', [])
            ->assertJsonPath('data.can', ['update' => true, 'delete' => true])
            ->json('data.id');
        $paper = $this->postJson($this->toPublication('publicationFormats'), ['name' => ['en' => 'Paperback'], 'isPhysical' => true])->assertCreated()->assertJsonPath('data.isPhysical', true)->json('data.id');
        $this->postJson($this->toPublication('publicationFormats'), ['name' => ['en' => 'Again'], 'urlPath' => 'pdf'])->assertUnprocessable();
        $elsewhere = $this->postJson($this->toPublication('publicationFormats'), ['name' => ['en' => 'Elsewhere'], 'remoteUrl' => 'https://example.org/moss'])->assertCreated()->assertJsonPath('data.isPhysical', false)->json('data.id');
        $this->deleteJson($this->toPublication("publicationFormats/$elsewhere"))->assertNoContent();

        $this->patchJson($this->toPublication("publicationFormats/$pdf"), ['isAvailable' => true])->assertOk()->assertJsonPath('data.isAvailable', true)->assertJsonPath('data.name.en', 'PDF');
        $this->putJson($this->toPublication('publicationFormats/order'), ['publicationFormatIds' => [$paper, $pdf]])->assertNoContent();
        $this->getJson($this->toPublication('publicationFormats'))->assertOk()->assertJsonPath('data.*.id', [$paper, $pdf]);

        $this->deleteJson($this->toPublication("publicationFormats/$paper"))->assertNoContent();
        $this->assertSame([$pdf], PublicationFormat::query()->pluck('publication_format_id')->all());
        $this->assertSame('DA', PublicationFormat::query()->sole()->entry_key);
    }

    public function test_the_code_of_a_format_stays_what_somebody_chose(): void
    {
        $this->as($this->editor);
        $codeOf = fn (int $id) => PublicationFormat::find($id)->entry_key;
        $create = fn (array $format) => $this->postJson($this->toPublication('publicationFormats'), ['name' => ['en' => 'Moss'], ...$format])->assertCreated()->json('data.id');

        $this->assertSame(['DA', 'BC'], [$codeOf($create(['isPhysical' => false])), $codeOf($create(['isPhysical' => true]))]);
        $hardback = $create(['isPhysical' => true, 'entryKey' => 'BB']);
        $this->patchJson($this->toPublication("publicationFormats/$hardback"), ['isPhysical' => false])->assertOk()->assertJsonPath('data.entryKey', 'BB');
        $this->patchJson($this->toPublication("publicationFormats/$hardback"), ['entryKey' => 'hardback'])->assertUnprocessable();

        $this->patchJson($this->toPublication("publicationFormats/$hardback"), ['publisherId' => 'moss'])->assertOk()->assertJsonPath('data.publisherId', 'moss');
        // Every format has its own.
        $this->patchJson($this->toPublication("publicationFormats/{$create(['isPhysical' => true])}"), ['publisherId' => 'moss'])->assertJsonValidationErrors('publisherId');
    }

    public function test_the_history_says_what_happened_to_formats(): void
    {
        $this->as($this->editor);
        $id = $this->postJson($this->toPublication('publicationFormats'), ['name' => ['en' => 'PDF']])->assertCreated()->json('data.id');
        $this->patchJson($this->toPublication("publicationFormats/$id"), ['isAvailable' => true])->assertOk();
        $this->patchJson($this->toPublication("publicationFormats/$id"), ['name' => ['en' => 'EPUB']])->assertOk();
        $this->patchJson($this->toPublication("publicationFormats/$id"), ['isAvailable' => false])->assertOk();
        $this->deleteJson($this->toPublication("publicationFormats/$id"))->assertNoContent();
        // Written by version 3
        $this->submission->eventLog()->create(['event_type' => 68435473, 'date_logged' => now()->addMinute(), 'user_id' => $this->editor->id, 'message' => FormatEvent::FormatMetadataUpdated->message(), 'is_translated' => false, 'publication_format_name' => ['en' => 'Old']]);

        $entries = collect($this->getJson($this->to('activity'))->assertOk()->json('data'))->filter(fn (array $entry) => str_starts_with((string) $entry['type'], 'format'));

        $this->assertSame(['formatMetadataUpdated', 'formatRemoved', 'formatMadeUnavailable', 'formatMadeAvailable', 'formatCreated'], $entries->pluck('type')->all());
        $this->assertSame([], $entries->reject(fn (array $entry) => preg_match('/Old|PDF|EPUB/', $entry['text']) === 1)->all());
        $this->assertStringNotContainsString('{$', $entries->pluck('text')->join(' '));
    }

    public function test_only_what_costs_nothing_is_open(): void
    {
        $format = $this->addFormat('PDF');
        $this->as($this->editor);
        $file = SubmissionFile::find($this->addFile('galley', 'Moss.pdf', ['publicationFormatId' => $format->id]));
        $isOpen = fn (array $terms) => Terms::isOpen($file->fill($terms));

        $this->assertTrue($isOpen(['sales_type' => 'openAccess', 'direct_sales_price' => '0']));
        // Version 3 looked at the price alone.
        $this->assertTrue($isOpen(['sales_type' => null, 'direct_sales_price' => '0']));
        $this->assertFalse($isOpen(['sales_type' => 'openAccess', 'direct_sales_price' => null]));
        $this->assertFalse($isOpen(['sales_type' => 'openAccess', 'direct_sales_price' => '']));
        $this->assertFalse($isOpen(['sales_type' => 'directSales', 'direct_sales_price' => '9.90']));
        $this->assertFalse($isOpen(['sales_type' => 'notAvailable', 'direct_sales_price' => null]));
    }

    public function test_a_file_is_free_for_sale_or_not_available(): void
    {
        $format = $this->addFormat('PDF');
        $this->as($this->editor);
        $file = $this->addFile('galley', 'Moss.pdf', ['publicationFormatId' => $format->id]);
        $url = $this->toPublication("publicationFormats/$format->id/files/$file/terms");

        $this->putJson($url, ['salesType' => 'directSales', 'price' => '10.5'])->assertOk()->assertJsonPath('data.fileTerms.0', ['fileId' => $file, 'salesType' => 'directSales', 'price' => '10.50', 'currency' => null]);
        $this->assertDatabaseHas('submission_files', ['submission_file_id' => $file, 'direct_sales_price' => '10.50']);
        foreach ([null, '0', '0.00', '-1', '1,500.00', '9.999', 'ten'] as $price) {
            $this->putJson($url, ['salesType' => 'directSales', 'price' => $price])->assertJsonValidationErrors(['price' => __('payment.directSales.validPriceRequired')]);
        }
        $this->putJson($url, ['salesType' => 'gift'])->assertJsonValidationErrors('salesType');

        // A price that is not asked for does not count.
        $this->putJson($url, ['salesType' => 'notAvailable', 'price' => '9'])->assertOk()->assertJsonPath('data.fileTerms.0.price', null)->assertJsonPath('data.fileTerms.0.salesType', 'notAvailable');
        $this->putJson($url, ['salesType' => 'openAccess'])->assertOk()->assertJsonPath('data.fileTerms.0.salesType', 'openAccess');

        $other = $this->addFormat('EPUB');
        $this->putJson($this->toPublication("publicationFormats/$other->id/files/$file/terms"), ['salesType' => 'openAccess'])->assertNotFound();
        $this->as($this->author)->putJson($url, ['salesType' => 'openAccess'])->assertForbidden();
    }

    #[TestWith(['9.99', '9.99'])]
    #[TestWith(['25', '25.00'])]
    #[TestWith(['1,500.50', '1500.50'])]
    #[TestWith(['1,500', '1500.00'])]
    #[TestWith(['5,99', '5.99'])]
    #[TestWith(['.99', '0.99'])]
    #[TestWith(['0.00', null])]
    #[TestWith(['', null])]
    #[TestWith([null, null])]
    public function test_prices_of_version_3_are_understood(?string $stored, ?string $price): void
    {
        $this->assertSame($price, Terms::price(new SubmissionFile()->forceFill(['direct_sales_price' => $stored])));
    }

    public function test_p5_a_format_has_several_files_which_go_with_it(): void
    {
        $format = $this->addFormat('PDF');
        $chapter = $this->addChapter('Moss');
        $this->as($this->editor);
        $whole = $this->addFile('galley', 'Whole.pdf', ['publicationFormatId' => $format->id]);
        $part = $this->addFile('galley', 'Moss.pdf', ['publicationFormatId' => $format->id, 'chapterId' => $chapter->id]);

        $this->getJson($this->toPublication("publicationFormats/$format->id"))->assertOk()
            ->assertJsonPath('data.files.*.id', [$whole, $part])
            ->assertJsonPath('data.files.1.chapterId', $chapter->id)
            // New files are open to read.
            ->assertJsonPath('data.fileTerms', [['fileId' => $whole, 'salesType' => 'openAccess', 'price' => null, 'currency' => null], ['fileId' => $part, 'salesType' => 'openAccess', 'price' => null, 'currency' => null]]);

        $this->assertStringStartsWith("presses/{$this->press->id}/monographs/{$this->submission->id}/", SubmissionFile::find($whole)->file->path);

        $this->deleteJson($this->toPublication("chapters/$chapter->id"))->assertNoContent();
        $this->assertNull(SubmissionFile::find($part)->chapter_id);
        $this->deleteJson($this->toPublication("publicationFormats/$format->id"))->assertNoContent();
        $this->assertSame(0, SubmissionFile::query()->count());
    }

    public function test_a_format_takes_files_that_the_book_has_already(): void
    {
        $format = $this->addFormat('PDF');
        $final = $this->as($this->editor)->addFile('productionReady', 'Final.pdf');

        $copy = $this->postJson($this->to("files/$final/copies"), ['fileStage' => 'galley', 'publicationFormatId' => $format->id])->assertCreated()->json('data.id');

        $this->assertNotSame($final, $copy);
        $this->assertSame([$copy], $format->files()->pluck('submission_file_id')->all());
        $this->postJson($this->to("files/$final/copies"), ['fileStage' => 'galley'])->assertUnprocessable();
    }

    public function test_p5_the_chapter_of_a_file_is_one_of_the_same_version(): void
    {
        $format = $this->addFormat('PDF');
        $chapter = $this->addChapter('Moss');
        $elsewhere = Chapter::create(['publication_id' => Contributor::factory()->create()->publication_id, 'title' => ['en' => 'Elsewhere'], 'seq' => 1]);
        $this->as($this->editor);
        $file = $this->addFile('galley', 'Moss.pdf', ['publicationFormatId' => $format->id]);

        $this->patchJson($this->to("files/$file"), ['chapterId' => $elsewhere->id])->assertUnprocessable()->assertJsonStructure(['errors' => ['chapterId']]);
        $this->patchJson($this->to("files/$file"), ['chapterId' => $chapter->id])->assertOk()->assertJsonPath('data.chapterId', $chapter->id);
        $this->patchJson($this->to("files/$file"), ['chapterId' => null])->assertOk()->assertJsonPath('data.chapterId', null);
    }

    public function test_p5_only_the_editorial_team_changes_formats(): void
    {
        $format = $this->addFormat('PDF', isAvailable: false);

        $this->as($this->author)->getJson($this->toPublication('publicationFormats'))->assertOk()->assertJsonPath('data.0.can', ['update' => false, 'delete' => false]);
        $this->patchJson($this->toPublication("publicationFormats/$format->id"), ['isAvailable' => true])->assertForbidden();
        $this->postJson($this->toPublication('publicationFormats'), ['name' => ['en' => 'Mine']])->assertForbidden();
    }
}
