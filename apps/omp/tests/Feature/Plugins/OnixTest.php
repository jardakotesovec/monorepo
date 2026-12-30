<?php

namespace Tests\Feature\Plugins;

use App\Models\PublicationFormat;
use App\Models\Representative;
use App\Onix\ProductWriter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Actions\Publications\PublishPublication;
use Pkp\Core\Actions\Publications\SaveContributor;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Xml\XmlDocument;
use SimpleXMLElement;
use Tests\ShelvesBooks;
use Tests\TestCase;

final class OnixTest extends TestCase
{
    use ShelvesBooks;

    private const array EVERYWHERE = ['regions_included' => ['WORLD']];

    private const array ON_SALE = ['market_date_role' => '01', 'market_date_format' => '00', 'market_date' => '20260210'];

    protected function setUp(): void
    {
        Carbon::setTestNow('2026-02-10 12:00');
        parent::setUp();
        $this->press->update(['publisher' => 'Moss & Sons', 'location' => 'Vancouver', 'code_type' => '01', 'code_value' => 'MOSS']);
    }

    public function test_a_book_that_has_everything(): void
    {
        $this->describeBook();
        $paperback = $this->paperback();
        $pdf = $this->addFormat('PDF');
        $pdf->update(['front_matter' => 'xii', 'technical_protection_code' => '00', 'returnable_indicator_code' => null]);
        $pdf->identificationCodes()->createMany([['code' => '15', 'value' => '9789519854892'], ['code' => '06', 'value' => '10.1234/an-old-one']]);
        $pdf->update(['doi_id' => Doi::create(['context_id' => $this->press->id, 'doi' => '10.1234/moss.pdf', 'status' => 1])->id]);
        $this->as($this->editor)->addFile('galley', 'moss.pdf', ['publicationFormatId' => $pdf->id]);
        Storage::disk('local')->put($pdf->files()->sole()->file->path, str_repeat('.', 512 * 1024));

        $products = $this->export()->Product;

        $this->assertCount(2, $products);
        [$first, $second] = [$products[0], $products[1]];
        $host = parse_url(config('app.url'), PHP_URL_HOST);
        $this->assertSame("$host.moss.$paperback->id", (string) $first->RecordReference);
        $this->assertSame([['ProductIDType' => '15', 'IDValue' => '9789519854885']], $this->all($first->ProductIdentifier));
        $this->assertSame([['ProductIDType' => '15', 'IDValue' => '9789519854892'], ['ProductIDType' => '06', 'IDValue' => '10.1234/moss.pdf']], $this->all($second->ProductIdentifier));

        $this->assertDescription($first->DescriptiveDetail);
        $this->assertSame('DA', (string) $second->DescriptiveDetail->ProductForm);
        $this->assertSame('00', (string) $second->DescriptiveDetail->EpubTechnicalProtection);
        $this->assertSame(['ExtentType' => '03', 'ExtentValueRoman' => 'xii', 'ExtentUnit' => '03'], (array) $second->DescriptiveDetail->Extent[0]);
        $this->assertSame(['ExtentType' => '22', 'ExtentValue' => '0.5', 'ExtentUnit' => '19'], (array) $second->DescriptiveDetail->Extent[1]);

        $this->assertSame([['TextType' => '02', 'ContentAudience' => '00', 'Text' => 'Moss & more. Second paragraph.'], ['TextType' => '03', 'ContentAudience' => '00', 'Text' => 'Moss & more. Second paragraph.']], $this->all($first->CollateralDetail->TextContent));
        $this->assertStringContainsString("/presses/{$this->press->id}/submission_", (string) $first->CollateralDetail->SupportingResource->ResourceVersion->ResourceLink);

        $this->assertPublishing($first->PublishingDetail);

        $this->assertSame('06', (string) $first->RelatedMaterial->RelatedProduct->ProductRelationCode);
        $this->assertSame($this->all($second->ProductIdentifier), $this->all($first->RelatedMaterial->RelatedProduct->ProductIdentifier));

        $this->assertSupply($first->ProductSupply);
        $this->assertCount(0, $second->ProductSupply);
        $this->assertSame([], $this->warnings(), 'All of it is in the file.');
    }

    public function test_every_other_format_is_a_related_product_of_its_own(): void
    {
        foreach (['PDF' => '9789519854885', 'EPUB' => '9789519854892', 'HTML' => null, 'Audio' => '9789519854908'] as $name => $isbn) {
            $format = $this->addFormat($name);
            $isbn === null || $format->identificationCodes()->create(['code' => '15', 'value' => $isbn]);
        }

        $products = $this->export()->Product;

        $this->assertSame(['9789519854892', '9789519854908'], array_map(fn (SimpleXMLElement $related) => (string) $related->ProductIdentifier->IDValue, iterator_to_array($products[0]->RelatedMaterial->RelatedProduct, false)));
        $this->assertCount(3, $products[2]->RelatedMaterial->RelatedProduct);
        $this->assertSame(['ProductIDType' => '01', 'IDTypeName' => 'PKID', 'IDValue' => (string) $this->publication()->publicationFormats[2]->id], (array) $products[2]->ProductIdentifier);
    }

    public function test_what_onix_does_not_allow_is_left_out_and_named(): void
    {
        $paperback = $this->paperback();
        $paperback->update(['height' => 'tall', 'thickness' => '12', 'thickness_unit_code' => null, 'weight' => '1e3', 'back_matter' => 'some', 'entry_key' => 'XX', 'product_form_detail_code' => '']);
        $paperback->markets()->delete();
        $market = [...self::ON_SALE, 'currency_code' => 'EUR'];
        $paperback->markets()->createMany([
            [...$market, 'price' => 'ten', ...self::EVERYWHERE],
            [...$market, 'price' => '0', ...self::EVERYWHERE],
            [...$market, 'price' => '20', 'tax_rate_code' => 'S', 'tax_type_code' => '01', 'discount' => '200', 'market_date' => ''],
        ]);
        $paperback->salesRights()->create(['type' => '02']);
        $this->submission->update(['audience_range_qualifier' => '11']);
        $this->publication()->update(['license_url' => 'https://example.org/licence', 'abstract' => null]);

        $product = $this->export()->Product;

        $this->assertSame('00', (string) $product->DescriptiveDetail->ProductForm);
        $this->assertSame(['02'], array_map(fn (SimpleXMLElement $measure) => (string) $measure->MeasureType, iterator_to_array($product->DescriptiveDetail->Measure, false)));
        $this->assertCount(0, $product->DescriptiveDetail->AudienceRange);
        $this->assertCount(0, $product->DescriptiveDetail->EpubLicense);
        $this->assertCount(0, $product->CollateralDetail);
        $this->assertCount(2, $product->PublishingDetail->SalesRights);
        $this->assertSame(['04', '01', ''], array_map(fn (SimpleXMLElement $supply) => (string) $supply->SupplyDetail->UnpricedItemType, iterator_to_array($product->ProductSupply, false)));
        $this->assertSame(['PriceAmount' => '20', 'CurrencyCode' => 'EUR'], (array) $product->ProductSupply[2]->SupplyDetail->Price);
        $this->assertCount(0, $product->ProductSupply[2]->Market);

        $warnings = $this->warnings();
        $this->assertSame(['On moss'], array_values(array_unique(array_column($warnings, 'place'))));
        $texts = implode("\n", array_column($warnings, 'text'));

        foreach (['"tall"', '"1e3"', '"some"', '"XX"', '"ten"', '"200"', 'The Thickness', 'The SalesRights', 'The Territory', 'The tax'] as $expected) {
            $this->assertStringContainsString($expected, $texts);
        }
    }

    /** In 3.6 the four could be saved empty, and a book is published with what they are on that day. */
    public function test_a_press_has_to_say_who_publishes(): void
    {
        $this->addFormat('PDF');
        $this->press->update(['publisher' => null]);
        app(PublishPublication::class)->handle($this->publication(), $this->manager);
        $notices = fn (string $tool) => array_column($this->as($this->manager)->getJson($this->url("tools/$tool"))->assertOk()->json('data.operations'), 'notice', 'name');

        foreach (['onix' => 'books', 'native' => 'monographs'] as $tool => $export) {
            $this->assertStringContainsString('/management/settings/context">Press Settings', $notices($tool)[$export]);
        }

        $this->assertSame('failed', $this->start()['status']);
        $this->assertStringStartsWith('This press is missing some required information', $this->warnings('error')[0]['text']);

        $this->press->update(['publisher' => 'Moss & Sons']);
        $this->assertNull($notices('onix')['books']);
        $this->assertSame('Moss Press', (string) $this->export()->Product->PublishingDetail->Publisher->PublisherName);
        $this->assertStringContainsString('No publisher is recorded for "On moss"', $this->warnings()[0]['text']);
    }

    public function test_books_without_a_format_are_named(): void
    {
        $this->assertSame('failed', $this->start()['status']);
        $this->assertStringContainsString('nothing to export', $this->warnings('error')[0]['text']);

        $other = $this->book('On ferns', '2026-01-01');
        PublicationFormat::create(['publication_id' => $other->current_publication_id, 'name' => ['en' => 'PDF'], 'entry_key' => 'DA', 'is_available' => true, 'is_approved' => true, 'seq' => 1]);
        $this->assertCount(1, $this->export()->Product);
        $this->assertSame(['On moss' => 'The book has no publication format, so it is not in the file.'], array_column($this->warnings(), 'text', 'place'));
    }

    public function test_only_those_who_import_and_export_can_do_it_and_only_with_their_own_books(): void
    {
        $this->addFormat('PDF');
        $foreign = Press::factory()->create(['path' => 'fern']);
        $this->submission->replicate()->fill(['context_id' => $foreign->id])->save();

        $this->as($this->editor)->postJson($this->url('tools/onix/runs'), ['operation' => 'books', 'all' => true])->assertForbidden();
        $this->assertCount(1, $this->export()->Product);
    }

    public function test_the_number_of_queries_does_not_grow_with_the_books(): void
    {
        $count = function (): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->export();

            return count(DB::getQueryLog());
        };

        $this->describeBook();
        $this->paperback();
        $one = $count();

        foreach (['On ferns', 'On lichen'] as $title) {
            $publication = $this->book($title, '2026-01-01')->currentPublication()->first();
            $format = PublicationFormat::create(['publication_id' => $publication->id, 'name' => ['en' => 'PDF'], 'entry_key' => 'DA', 'is_available' => true, 'is_approved' => true, 'seq' => 1]);
            $format->markets()->create([...self::ON_SALE, 'price' => '5', 'currency_code' => 'EUR', ...self::EVERYWHERE]);
            Contributor::factory()->for($publication)->create();
        }

        // Settings of a few models more, but nothing for every book.
        $this->assertLessThanOrEqual($one + 2, $count());
    }

    private function assertDescription(SimpleXMLElement $detail): void
    {
        $this->assertSame(['00', 'BC', 'B102', 'CA'], [(string) $detail->ProductComposition, (string) $detail->ProductForm, (string) $detail->ProductFormDetail, (string) $detail->CountryOfManufacture]);
        $this->assertSame([
            ['MeasureType' => '01', 'Measurement' => '21.5', 'MeasureUnitCode' => 'cm'],
            ['MeasureType' => '02', 'Measurement' => '15', 'MeasureUnitCode' => 'cm'],
            ['MeasureType' => '03', 'Measurement' => '2', 'MeasureUnitCode' => 'cm'],
        ], $this->all($detail->Measure));
        $this->assertSame('CC Attribution 4.0', (string) $detail->EpubLicense->EpubLicenseName);
        $this->assertSame(['TitleElementLevel' => '02', 'PartNumber' => 'Volume 3', 'TitlePrefix' => 'The', 'TitleWithoutPrefix' => 'Green Books', 'Subtitle' => 'Plants'], (array) $detail->Collection->TitleDetail->TitleElement);
        $this->assertSame(['TitleElementLevel' => '01', 'TitlePrefix' => 'The', 'TitleWithoutPrefix' => 'Moss & I', 'Subtitle' => 'A story'], (array) $detail->TitleDetail->TitleElement);

        $this->assertCount(3, $detail->Contributor);
        $this->assertSame([
            'SequenceNumber' => '1', 'ContributorRole' => ['A01', 'B01'],
            'NameIdentifier' => ['NameIDType' => '21', 'IDValue' => 'https://orcid.org/0000-0002-1825-0097'],
            'PersonName' => 'Ambrose Vexley', 'PersonNameInverted' => 'Vexley, Ambrose', 'NamesBeforeKey' => 'Ambrose', 'KeyNames' => 'Vexley',
            'ProfessionalAffiliation' => ['Affiliation' => 'Moss Institute'], 'BiographicalNote' => 'Lives & works.',
            'ContributorPlace' => ['ContributorPlaceRelator' => '04', 'CountryCode' => 'CA'],
        ], $this->all($detail->Contributor)[0]);
        $this->assertSame('Society for Moss', (string) $detail->Contributor[1]->CorporateName);
        $this->assertSame('02', (string) $detail->Contributor[2]->UnnamedPersons);

        $this->assertSame('eng', (string) $detail->Language->LanguageCode);
        $this->assertSame([['ExtentType' => '03', 'ExtentValue' => '12', 'ExtentUnit' => '03'], ['ExtentType' => '04', 'ExtentValue' => '5', 'ExtentUnit' => '03']], $this->all($detail->Extent));
        $this->assertSame('moss; peat', (string) $detail->Subject[0]->SubjectHeadingText);
        $this->assertSame(['PSTH', 'WM'], [(string) $detail->Subject[1]->SubjectCode, (string) $detail->Subject[2]->SubjectCode]);
        $this->assertCount(1, $detail->Subject[1]->MainSubject);
        $this->assertCount(0, $detail->Subject[2]->MainSubject);
        $this->assertCount(3, $detail->Subject);
        $this->assertSame(['AudienceCodeType' => '01', 'AudienceCodeValue' => '05'], (array) $detail->Audience);
        $this->assertSame(['AudienceRangeQualifier' => '11', 'AudienceRangePrecision' => ['03', '04'], 'AudienceRangeValue' => ['15', '18']], (array) $detail->AudienceRange);
    }

    private function assertPublishing(SimpleXMLElement $detail): void
    {
        $this->assertSame('Bryology', (string) $detail->Imprint->ImprintName);
        $this->assertSame('Moss & Sons', (string) $detail->Publisher[0]->PublisherName);
        $this->assertSame([['WebsiteRole' => '18', 'WebsiteLink' => config('app.url').'/moss'], ['WebsiteRole' => '29', 'WebsiteLink' => config('app.url')."/moss/catalog/book/{$this->submission->id}"]], $this->all($detail->Publisher[0]->Website));
        $this->assertSame(['16', 'Moss Fund'], [(string) $detail->Publisher[1]->PublishingRole, (string) $detail->Publisher[1]->PublisherName]);
        $this->assertSame([['FundingIDType' => '01', 'IDTypeName' => 'Award/Grant Number', 'IDValue' => 'M-1'], ['FundingIDType' => '06', 'IDValue' => '10.1234/grant']], $this->all($detail->Publisher[1]->Funding->FundingIdentifier));
        $this->assertSame('Vancouver', (string) $detail->CityOfPublication);
        $this->assertSame(['01', '20260210', '00'], [(string) $detail->PublishingDate->PublishingDateRole, (string) $detail->PublishingDate->Date, (string) $detail->PublishingDate->Date['dateformat']]);
        $this->assertSame([
            ['SalesRightsType' => '01', 'Territory' => ['CountriesIncluded' => 'CA US', 'RegionsIncluded' => 'GB-SCT']],
            ['SalesRightsType' => '03', 'Territory' => ['RegionsIncluded' => 'WORLD']],
        ], $this->all($detail->SalesRights));
        $this->assertSame('03', (string) $detail->ROWSalesRightsType);
    }

    private function assertSupply(SimpleXMLElement $supply): void
    {
        $this->assertCount(2, $supply);
        $this->assertSame(['Territory' => ['RegionsIncluded' => 'WORLD', 'CountriesExcluded' => 'CA', 'RegionsExcluded' => 'GB-SCT']], $this->all($supply->Market)[0]);
        $agent = $supply[0]->MarketPublishingDetail->PublisherRepresentative;
        $this->assertSame(['05', 'Agent Smith', '555', 'smith@example.org', '06', '0614141000012'], [(string) $agent->AgentRole, (string) $agent->AgentName, (string) $agent->TelephoneNumber, (string) $agent->EmailAddress, (string) $agent->AgentIdentifier->AgentIDType, (string) $agent->AgentIdentifier->IDValue]);
        $this->assertSame(['MarketDateRole' => '01', 'DateFormat' => '00', 'Date' => '20260210'], (array) $supply[0]->MarketPublishingDetail->MarketDate);

        $detail = $supply[0]->SupplyDetail;
        $this->assertSame(['09', 'Moss & Sons', 'office@example.org', config('app.url').'/moss'], [(string) $detail->Supplier->SupplierRole, (string) $detail->Supplier->SupplierName, (string) $detail->Supplier->EmailAddress, (string) $detail->Supplier->Website->WebsiteLink]);
        $this->assertSame(['02', 'Y', '21'], [(string) $detail->ReturnsConditions->ReturnsCodeType, (string) $detail->ReturnsConditions->ReturnsCode, (string) $detail->ProductAvailability]);
        $this->assertSame(['PriceType' => '01', 'Discount' => ['DiscountPercent' => '10'], 'PriceAmount' => '29.95', 'Tax' => ['TaxType' => '01', 'TaxRateCode' => 'Z', 'TaxRatePercent' => '0', 'TaxableAmount' => '29.95'], 'CurrencyCode' => 'CAD'], $this->all($detail->Price)[0]);

        $second = $supply[1]->SupplyDetail;
        $this->assertSame(['08', 'Bookshop'], [(string) $second->Supplier->SupplierRole, (string) $second->Supplier->SupplierName]);
        $this->assertCount(0, $second->Price->Tax, 'The price has the tax in it.');
    }

    /** All that ONIX has a place for in a book. */
    private function describeBook(): void
    {
        $series = $this->series('green', ['title' => ['en' => 'Green Books'], 'prefix' => ['en' => 'The'], 'subtitle' => ['en' => 'Plants']]);
        $publication = $this->publication();
        $publication->update([
            Series::keyName() => $series->id, 'series_position' => 'Volume 3',
            'prefix' => ['en' => 'The'], 'title' => ['en' => '<i>Moss</i> &amp; I'], 'subtitle' => ['en' => 'A <b>story</b>'],
            'abstract' => ['en' => '<p>Moss &amp; more.</p><p>Second paragraph.</p>'], 'license_url' => 'https://creativecommons.org/licenses/by/4.0/',
            'keywords' => ['en' => [['name' => 'moss'], ['name' => 'peat']]],
            'subjects' => ['en' => [['name' => 'Free text'], ['name' => 'Bryology', 'source' => 'thema', 'identifier' => 'PSTH'], ['name' => 'Gardening', 'source' => 'thema', 'identifier' => 'WM']]],
        ]);
        $upload = $this->as($this->editor)->postJson($this->url('uploads'), ['file' => UploadedFile::fake()->image('cover.png', 10, 10)])->assertCreated()->json('data.id');
        $this->patchJson($this->toPublication(), ['coverImage' => ['en' => ['uploadId' => $upload]]])->assertOk();

        $roles = $this->press->contributorRoles()->get()->keyBy('contributor_role_identifier');
        $save = app(SaveContributor::class);
        $save->handle($publication, new Contributor([
            'given_name' => ['en' => 'Ambrose'], 'family_name' => ['en' => 'Vexley'], 'email' => 'vexley@example.org', 'country' => 'CA', 'biography' => ['en' => '<p>Lives &amp; works.</p>'],
            'orcid' => 'https://orcid.org/0000-0002-1825-0097', 'is_orcid_verified' => true,
        ]), ['role_ids' => [$roles[ContributorRoleType::Author->value]->id, $roles[ContributorRoleType::Editor->value]->id], 'affiliations' => [['name' => ['en' => 'Moss Institute']]]], null);
        $save->handle($publication, new Contributor(['contributor_type' => ContributorType::Organization, 'organization_name' => ['en' => 'Society for Moss']]), [], null);
        $save->handle($publication, new Contributor(['contributor_type' => ContributorType::Anonymous]), [], null);

        $this->submission->update(['audience' => '05', 'audience_range_qualifier' => '11', 'audience_range_from' => '15', 'audience_range_to' => '18']);
        Funder::create(['submission_id' => $this->submission->id, 'name' => ['en' => 'Moss Fund'], 'grants' => [['grantNumber' => 'M-1', 'grantName' => null, 'grantDoi' => '10.1234/grant']]]);
        $this->press->update(['enable_dois' => true, 'enabled_doi_types' => ['representation']]);
    }

    private function paperback(): PublicationFormat
    {
        $format = $this->addFormat('Paperback');
        $format->update([
            'physical_format' => true, 'entry_key' => 'BC', 'product_form_detail_code' => 'B102', 'country_manufacture_code' => 'CA', 'imprint' => 'Bryology',
            'height' => '21.5', 'height_unit_code' => 'cm', 'width' => '15', 'width_unit_code' => 'cm', 'thickness' => '2', 'thickness_unit_code' => 'cm',
            'front_matter' => '12', 'back_matter' => '5', 'returnable_indicator_code' => 'Y', 'product_availability_code' => '21',
        ]);
        $format->identificationCodes()->create(['code' => '15', 'value' => '9789519854885']);
        $format->publicationDates()->create(['role' => '01', 'date_format' => '00', 'date' => '20260210']);
        $format->salesRights()->create(['type' => '01', 'countries_included' => ['CA', 'US'], 'regions_included' => ['GB-SCT'], 'countries_excluded' => ['FR']]);
        $format->salesRights()->create(['type' => '03', 'row_setting' => true]);

        $person = fn (array $attributes) => Representative::create(['submission_id' => $this->submission->id, ...$attributes])->id;
        $agent = $person(['is_supplier' => false, 'role' => '05', 'name' => 'Agent Smith', 'phone' => '555', 'email' => 'smith@example.org', 'url' => 'https://example.org/smith', 'representative_id_type' => '06', 'representative_id_value' => '0614141000012']);
        $supplier = $person(['is_supplier' => true, 'role' => '08', 'name' => 'Bookshop', 'phone' => '556', 'email' => 'shop@example.org', 'url' => 'https://example.org/shop']);
        $market = [...self::ON_SALE, 'price' => '29.95', 'currency_code' => 'CAD', 'tax_rate_code' => 'Z', 'tax_type_code' => '01'];
        $format->markets()->create([...$market, ...self::EVERYWHERE, 'countries_excluded' => ['CA'], 'regions_excluded' => ['GB-SCT'], 'price_type_code' => '01', 'discount' => '10', 'agent_id' => $agent]);
        $format->markets()->create([...$market, 'countries_included' => ['CA'], 'price_type_code' => '02', 'tax_rate_code' => 'S', 'supplier_id' => $supplier]);

        return $format;
    }

    /** @return array<string, mixed> the run as the API tells about it */
    private function start(): array
    {
        return $this->as($this->manager)->postJson($this->url('tools/onix/runs'), ['operation' => 'books', 'all' => true])->assertAccepted()->json('data');
    }

    /** The file as a program of the trade gets it, which has to follow the schema. */
    private function export(): SimpleXMLElement
    {
        $run = $this->start();
        $this->assertSame('done', $run['status'], json_encode($run, JSON_PRETTY_PRINT));
        $xml = $this->get($run['result']['url'])->assertOk()->streamedContent();
        $this->assertSame([], XmlDocument::schemaErrors($xml, base_path('plugins/onix/schema/ONIX_BookProduct_3.0_reference.xsd')));

        $message = new SimpleXMLElement($xml);
        $this->assertSame(['' => ProductWriter::NAMESPACE], array_diff_key($message->getDocNamespaces(), ['xsi' => null]));
        $this->assertSame(['Sender' => ['SenderIdentifier' => ['SenderIDType' => '01', 'IDValue' => 'MOSS'], 'SenderName' => 'Moss Press', 'ContactName' => 'Office', 'EmailAddress' => 'office@example.org'], 'SentDateTime' => '20260210'], $this->all($message->Header)[0]);

        return $message;
    }

    /** @return list<array{level: string, text: string, place: string|null}> of the last run */
    private function warnings(string $level = 'warning'): array
    {
        $id = $this->as($this->manager)->getJson($this->url('toolRuns'))->json('data.0.id');

        return array_values(array_filter($this->getJson($this->url("toolRuns/$id"))->json('data.messages'), fn (array $message) => $message['level'] === $level));
    }

    /** @return list<array<string, mixed>> */
    private function all(SimpleXMLElement $elements): array
    {
        return array_map(fn (SimpleXMLElement $element) => json_decode(json_encode($element), true), iterator_to_array($elements, false));
    }
}
