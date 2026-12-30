<?php

namespace Tests\Feature;

use App\Models\PublicationFormat;
use App\Models\Representative;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Tests\TestCase;

/** What the book trade has to know about a publication format. */
final class ProductApiTest extends TestCase
{
    private const array TERRITORY = ['countriesIncluded' => ['CA'], 'countriesExcluded' => [], 'regionsIncluded' => [], 'regionsExcluded' => ['CA-QC']];

    private const array MARKET = [
        ...self::TERRITORY,
        'marketDateRole' => '01', 'marketDateFormat' => '00', 'marketDate' => '20260210', 'price' => '29.95', 'currencyCode' => 'CAD',
        'priceTypeCode' => '02', 'taxRateCode' => 'S', 'taxTypeCode' => '02', 'discount' => '10', 'agentId' => null, 'supplierId' => null,
    ];

    private PublicationFormat $format;

    protected function setUp(): void
    {
        parent::setUp();
        $this->format = $this->addFormat('Paperback');
        $this->as($this->editor);
    }

    public function test_the_fields_of_a_format_are_kept(): void
    {
        $product = [
            'productCompositionCode' => '00', 'productFormDetailCode' => 'B101', 'productAvailabilityCode' => '21', 'returnableIndicatorCode' => 'Y',
            'technicalProtectionCode' => '00', 'countryManufactureCode' => 'CA', 'imprint' => 'Moss Books', 'fileSize' => '1.5', 'frontMatter' => '10', 'backMatter' => '24',
            'height' => '22.9', 'heightUnitCode' => 'cm', 'width' => '152', 'widthUnitCode' => 'mm', 'thickness' => '18', 'thicknessUnitCode' => 'mm',
            'weight' => '450', 'weightUnitCode' => 'gr',
        ];
        $answer = ['data' => [...$product, 'sizeOfFiles' => 0, 'identificationCodes' => [], 'publicationDates' => [], 'salesRights' => [], 'markets' => []]];

        $this->patchJson($this->product(), $product)->assertOk()->assertExactJson($answer);
        $this->getJson($this->product())->assertOk()->assertExactJson($answer);
        $this->patchJson($this->product(), ['imprint' => null])->assertOk()->assertJsonPath('data.imprint', null)->assertJsonPath('data.height', '22.9');
    }

    /** @param array<string, mixed> $entry */
    #[TestWith(['identificationCodes', ['code' => '15', 'value' => '978-951-98548-9-2'], ['value' => '978-951-98548-9-9']])]
    #[TestWith(['publicationDates', ['role' => '11', 'dateFormat' => '12', 'date' => 'Spring 2025'], ['dateFormat' => '05', 'date' => '2025']])]
    #[TestWith(['salesRights', ['type' => '01', ...self::TERRITORY, 'isRestOfWorld' => false], ['countriesIncluded' => [], 'isRestOfWorld' => true]])]
    #[TestWith(['markets', self::MARKET, ['price' => '25', 'countriesIncluded' => ['DE', 'AT']]])]
    public function test_the_entries_of_the_lists_are_added_changed_and_deleted(string $part, array $entry, array $changes): void
    {
        $id = $this->postJson($this->product($part), $entry)->assertCreated()->json('data.id');
        $this->getJson($this->product())->assertOk()->assertJsonPath("data.$part", [['id' => $id, ...$entry]]);

        $changed = ['id' => $id, ...$entry, ...$changes];
        $this->patchJson($this->product("$part/$id"), $changes)->assertOk()->assertExactJson(['data' => $changed]);
        $this->getJson($this->product())->assertOk()->assertJsonPath("data.$part", [$changed]);

        $this->deleteJson($this->product("$part/$id"))->assertNoContent();
        $this->getJson($this->product())->assertOk()->assertJsonPath("data.$part", []);
        $this->patchJson($this->product("$part/$id"), $changes)->assertNotFound();
    }

    /** @param array<string, mixed> $product */
    #[TestWith([['productCompositionCode' => null], 'productCompositionCode'])]
    #[TestWith([['productCompositionCode' => '99'], 'productCompositionCode'])]
    #[TestWith([['productAvailabilityCode' => null], 'productAvailabilityCode'])]
    #[TestWith([['frontMatter' => 'xii'], 'frontMatter'])]
    #[TestWith([['height' => 'tall'], 'height'])]
    #[TestWith([['weight' => '-1'], 'weight'])]
    #[TestWith([['weight' => '1e3'], 'weight'])]
    #[TestWith([['weight' => '1234567890'], 'weight'])]
    #[TestWith([['heightUnitCode' => 'gr'], 'heightUnitCode'])]
    #[TestWith([['weightUnitCode' => 'mm'], 'weightUnitCode'])]
    #[TestWith([['colour' => 'green'], 'colour'])]
    #[TestWith([['markets' => []], 'markets'])]
    public function test_mistakes_in_the_fields_are_found(array $product, string $property): void
    {
        $this->patchJson($this->product(), $product)->assertJsonValidationErrors($property);
        $this->assertSame([], array_filter($this->getJson($this->product())->assertOk()->json('data')));
    }

    /** @param array<string, mixed> $entry */
    #[TestWith(['identificationCodes', ['code' => '15', 'value' => ' '], 'value'])]
    #[TestWith(['publicationDates', ['role' => '01', 'dateFormat' => '00', 'date' => '2026'], 'date'])]
    #[TestWith(['publicationDates', ['role' => '01', 'dateFormat' => '00', 'date' => 'December'], 'date'])]
    #[TestWith(['publicationDates', ['role' => '01', 'dateFormat' => '98', 'date' => '2026'], 'dateFormat'])]
    #[TestWith(['salesRights', ['type' => '01'], 'countriesIncluded'])]
    #[TestWith(['salesRights', ['type' => '01', 'countriesIncluded' => ['Canada']], 'countriesIncluded.0'])]
    #[TestWith(['markets', [...self::MARKET, 'countriesIncluded' => []], 'countriesIncluded'])]
    #[TestWith(['markets', [...self::MARKET, 'price' => 'ten'], 'price'])]
    #[TestWith(['markets', [...self::MARKET, 'price' => null], 'price'])]
    #[TestWith(['markets', [...self::MARKET, 'price' => '1e3'], 'price'])]
    #[TestWith(['markets', [...self::MARKET, 'marketDate' => 'abc'], 'marketDate'])]
    #[TestWith(['markets', [...self::MARKET, 'discount' => '101'], 'discount'])]
    #[TestWith(['markets', [...self::MARKET, 'discount' => '-1'], 'discount'])]
    #[TestWith(['markets', [...self::MARKET, 'colour' => 'green'], 'colour'])]
    public function test_mistakes_in_an_entry_are_found(string $part, array $entry, string $property): void
    {
        $this->postJson($this->product($part), $entry)->assertJsonValidationErrors($property);
        $this->getJson($this->product())->assertOk()->assertJsonPath("data.$part", []);
    }

    public function test_an_entry_is_checked_with_what_stays_of_it(): void
    {
        $date = $this->add('publicationDates', ['role' => '01', 'dateFormat' => '00', 'date' => '20260210']);
        $this->patchJson($this->product("publicationDates/$date"), ['dateFormat' => '05'])->assertJsonValidationErrors('date');
        $market = $this->add('markets', self::MARKET);
        $this->patchJson($this->product("markets/$market"), ['countriesIncluded' => []])->assertJsonValidationErrors('countriesIncluded');
    }

    /** Two markets can be for the same country, e.g. with prices in two currencies. */
    public function test_a_format_has_each_kind_of_code_date_and_right_once(): void
    {
        $first = $this->add('identificationCodes', ['code' => '15', 'value' => '1']);
        $second = $this->add('identificationCodes', ['code' => '01', 'value' => '2']);
        $this->postJson($this->product('identificationCodes'), ['code' => '15', 'value' => '3'])->assertJsonValidationErrors('code');
        $this->patchJson($this->product("identificationCodes/$second"), ['code' => '15'])->assertJsonValidationErrors('code');
        $this->patchJson($this->product("identificationCodes/$first"), ['code' => '15', 'value' => '4'])->assertOk();

        $this->add('publicationDates', ['role' => '01', 'dateFormat' => '05', 'date' => '2026']);
        $this->postJson($this->product('publicationDates'), ['role' => '01', 'dateFormat' => '05', 'date' => '2027'])->assertJsonValidationErrors('role');

        $world = $this->add('salesRights', ['type' => '01', 'isRestOfWorld' => true]);
        $this->postJson($this->product('salesRights'), ['type' => '01', 'countriesIncluded' => ['CA']])->assertJsonValidationErrors('type');
        $this->postJson($this->product('salesRights'), ['type' => '02', 'isRestOfWorld' => true])->assertJsonValidationErrors('isRestOfWorld');
        $this->patchJson($this->product("salesRights/$world"), ['isRestOfWorld' => true])->assertOk();

        $this->add('markets', self::MARKET);
        $this->add('markets', [...self::MARKET, 'currencyCode' => 'USD']);

        $other = $this->addFormat('PDF');
        $this->postJson($this->toPublication("publicationFormats/$other->id/product/identificationCodes"), ['code' => '15', 'value' => '1'])->assertCreated();
        $this->patchJson($this->toPublication("publicationFormats/$other->id/product/identificationCodes/$first"), ['value' => '5'])->assertNotFound();
        $this->deleteJson($this->toPublication("publicationFormats/$other->id/product/identificationCodes/$first"))->assertNotFound();
    }

    /** @param non-empty-string $date */
    #[TestWith(['00', '20260210'])]
    #[TestWith(['03', '20264'])]
    #[TestWith(['13', '20260210T1200'])]
    #[TestWith(['25', '1447'])]
    #[TestWith(['32', 'Ramadan 1447'])]
    public function test_a_date_is_written_as_its_format_says(string $format, string $date): void
    {
        $this->postJson($this->product('publicationDates'), ['role' => '01', 'dateFormat' => $format, 'date' => $date])
            ->assertCreated()->assertJsonPath('data.date', $date);
    }

    public function test_a_market_names_an_agent_and_a_supplier_of_this_book(): void
    {
        $other = Submission::factory()->create(['context_id' => $this->press->id]);
        [$agent, $supplier, $stranger] = array_map(
            fn (array $details) => Representative::create(['name' => 'Moss Trade', 'role' => '05', 'submission_id' => $this->submission->id, ...$details])->id,
            [['is_supplier' => false], ['is_supplier' => true], ['is_supplier' => false, 'submission_id' => $other->id]],
        );

        $this->add('markets', [...self::MARKET, 'agentId' => $agent, 'supplierId' => $supplier]);
        $this->postJson($this->product('markets'), [...self::MARKET, 'agentId' => $supplier, 'supplierId' => $agent])->assertJsonValidationErrors(['agentId', 'supplierId']);
        $this->postJson($this->product('markets'), [...self::MARKET, 'agentId' => $stranger])->assertJsonValidationErrors('agentId');
    }

    public function test_the_size_of_the_files_that_readers_can_have_is_known(): void
    {
        [, $hidden] = array_map(function (string $name, float $megabytes) {
            $id = $this->addFile('galley', $name, ['publicationFormatId' => $this->format->id]);
            Storage::disk('local')->put(SubmissionFile::findOrFail($id)->file->path, str_repeat('m', (int) ($megabytes * 1024 ** 2)));

            return $id;
        }, ['Open.pdf', 'Hidden.pdf'], [0.25, 0.5]);

        $this->getJson($this->product())->assertOk()->assertJsonPath('data.sizeOfFiles', 0.75);
        $this->putJson($this->toPublication("publicationFormats/{$this->format->id}/files/$hidden/terms"), ['salesType' => 'notAvailable'])->assertOk();
        $this->getJson($this->product())->assertOk()->assertJsonPath('data.sizeOfFiles', 0.25);
    }

    public function test_an_isbn_is_one_of_the_codes_of_a_format(): void
    {
        $format = $this->toPublication("publicationFormats/{$this->format->id}");
        $this->add('identificationCodes', ['code' => '01', 'value' => 'MOSS-1']);
        $this->patchJson($format, ['isbn13' => '978-951-98548-9-2', 'isbn10' => '951-98548-9-4'])->assertOk()
            ->assertJsonPath('data.isbn13', '978-951-98548-9-2')->assertJsonPath('data.isbn10', '951-98548-9-4');
        $this->patchJson($format, ['isbn13' => '978-951-98548-9-9', 'isbn10' => null])->assertOk()->assertJsonPath('data.isbn10', null);

        $this->getJson($this->product())->assertOk()
            ->assertJsonPath('data.identificationCodes.*.code', ['01', '15'])->assertJsonPath('data.identificationCodes.*.value', ['MOSS-1', '978-951-98548-9-9']);
        $this->postJson($this->toPublication('publicationFormats'), ['name' => ['en' => 'EPUB'], 'isbn13' => '978-951-98548-9-0'])
            ->assertCreated()->assertJsonPath('data.isbn13', '978-951-98548-9-0');
    }

    public function test_only_those_who_manage_the_formats_see_and_change_it(): void
    {
        $this->as($this->author)->getJson($this->product())->assertForbidden();
        $this->patchJson($this->product(), ['imprint' => 'Mine'])->assertForbidden();
        $this->postJson($this->product('markets'), self::MARKET)->assertForbidden();
        $this->patchJson($this->product('markets/1'), self::MARKET)->assertForbidden();
        $this->deleteJson($this->product('markets/1'))->assertForbidden();
        $this->guest()->getJson($this->product())->assertUnauthorized();

        $other = Submission::factory()->create(['context_id' => $this->press->id]);
        $this->as($this->manager)->getJson($this->url("submissions/$other->id/publications/$other->current_publication_id/publicationFormats/{$this->format->id}/product"))->assertNotFound();
    }

    public function test_the_number_of_queries_does_not_depend_on_the_rows(): void
    {
        $this->add('markets', self::MARKET);
        $this->assertSameQueries($this->product(), fn () => array_map(fn () => $this->add('markets', self::MARKET), range(1, 4)));
    }

    private function product(string $path = ''): string
    {
        return $this->toPublication(rtrim("publicationFormats/{$this->format->id}/product/$path", '/'));
    }

    /** @param array<string, mixed> $entry */
    private function add(string $part, array $entry): int
    {
        return $this->postJson($this->product($part), $entry)->assertCreated()->json('data.id');
    }
}
