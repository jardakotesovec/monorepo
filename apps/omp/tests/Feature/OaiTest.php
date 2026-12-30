<?php

namespace Tests\Feature;

use App\Models\IdentificationCode;
use App\Models\PublicationFormat;
use App\Models\SalesRights;
use App\Publications\ContentsOfVersion;
use Pkp\Core\Actions\Contexts\DeleteContext;
use Pkp\Core\Actions\Publications\CreateVersion;
use Pkp\Core\Actions\Publications\PublishPublication;
use Pkp\Core\Actions\Publications\UnpublishPublication;
use Pkp\Core\Events\ContextAvailabilityChanged;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Support\Term;
use Pkp\Core\Testing\ReadsOai;
use Tests\ShelvesBooks;
use Tests\TestCase;

/** What others harvest from a press: the formats of its books. The protocol itself is tested in OJS. */
final class OaiTest extends TestCase
{
    use ReadsOai, ShelvesBooks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-01 12:00:00');
        config(['pkp.oai.repository_id' => 'omp.example.org']);
    }

    public function test_the_press_introduces_itself(): void
    {
        $this->series('bogs', ['prefix' => ['en' => 'The'], 'title' => ['en' => 'Green Books']]);
        $answer = $this->harvest('verb=Identify');

        $this->assertSame('oai:omp.example.org:publicationFormat/1', $answer->evaluate('string(//*[local-name()="sampleIdentifier"])'));
        $this->assertSame('Open Monograph Press', $answer->evaluate('string(//*[local-name()="toolkit"]/*[local-name()="title"])'));
        $this->assertSame(['moss' => 'Moss Press', 'moss:bogs' => 'The Green Books'], array_combine(...array_map(fn (string $name) => $this->values($this->harvest('verb=ListSets'), "//o:$name"), ['setSpec', 'setName'])));
    }

    public function test_a_format_in_dublin_core(): void
    {
        $this->press->update(['enable_dois' => true, 'publisher' => 'Bog House']);
        $book = $this->book('Moss', '2026-05-01', $this->series('bogs'))->currentPublication;
        $book->update([
            'subtitle' => ['en' => 'A Study'], 'keywords' => ['en' => [new Term('Bogs')]], 'type' => ['en' => 'Atlas'], 'pages' => '1-99', 'coverage' => ['en' => 'Norway'],
            'copyright_holder' => ['en' => 'Moss Press'], 'copyright_year' => 2026, 'doi_id' => Doi::factory()->for($this->press)->create(['doi' => '10.1234/book'])->id,
        ]);
        Contributor::factory()->for($book)->create(['given_name' => ['en' => 'Ambrose'], 'family_name' => ['en' => 'Vexley']]);
        $format = $this->format($book, ['doi_id' => Doi::factory()->for($this->press)->create(['doi' => '10.1234/pdf'])->id]);
        IdentificationCode::create(['publication_format_id' => $format->id, 'code' => '15', 'value' => '978-3-16-148410-0']);
        SalesRights::create(['publication_format_id' => $format->id, 'type' => '01', 'row_setting' => true]);

        $answer = $this->harvest("verb=GetRecord&metadataPrefix=oai_dc&identifier=oai:omp.example.org:publicationFormat/$format->id");

        $this->assertSame('moss:bogs', $answer->evaluate('string(//o:setSpec)'));
        foreach ([
            'title' => ['Moss: A Study'],
            'creator' => ['Vexley, Ambrose'],
            'subject' => ['Bogs'],
            'publisher' => ['Bog House'],
            'date' => ['2026-05-01'],
            'type' => ['Book', 'Atlas'],
            'format' => ['Digital (on physical carrier) (DA)'],
            'identifier' => ["http://localhost/moss/catalog/book/$book->submission_id", '10.1234/pdf', '978-3-16-148410-0'],
            'source' => ['Moss Press; 1-99'],
            'language' => ['eng'],
            'relation' => ['10.1234/book'],
            'coverage' => ['Norway'],
            'rights' => ['For sale with exclusive rights in the specified countries or territories (01)'],
        ] as $element => $values) {
            $this->assertSame($values, $this->values($answer, "//dc:$element"), $element);
        }
    }

    /** An answer that is no XML any more would end the harvest, and could say something else than the press does. */
    public function test_whatever_is_asked_and_whatever_a_book_says_is_only_text_in_the_answer(): void
    {
        $text = 'Moss & "fern" <b>\'s</b> ]]> <!-- &lt; --><error code="mine">';
        $series = $this->series('bogs', ['prefix' => ['en' => $text], 'title' => ['en' => $text]]);
        $this->press->update(['name' => ['en' => $text], 'publisher' => $text]);
        $book = $this->book('Moss', '2026-05-01', $series)->currentPublication;
        $book->update(['title' => ['en' => $text], 'abstract' => ['en' => "<p>$text</p>"], 'keywords' => ['en' => [new Term($text)]], 'type' => ['en' => $text], 'coverage' => ['en' => $text], 'copyright_holder' => ['en' => $text]]);
        Contributor::factory()->for($book)->create(['given_name' => ['en' => $text], 'family_name' => ['en' => $text]]);
        $format = $this->format($book, ['name' => ['en' => $text]]);
        IdentificationCode::create(['publication_format_id' => $format->id, 'code' => '15', 'value' => $text]);

        $record = $this->harvest('verb=ListRecords&metadataPrefix=oai_dc');
        // Names are without markup, a code is as it was typed.
        $plain = 'Moss & "fern" \'s ]]>';
        foreach (['title' => $plain, 'description' => $plain, 'publisher' => $plain, 'subject' => $plain, 'coverage' => $plain, 'creator' => "$plain, $plain"] as $element => $expected) {
            $this->assertSame([$expected], $this->values($record, "//dc:$element"), $element);
        }
        $this->assertContains($plain, $this->values($record, '//dc:type'));
        $this->assertContains($text, $this->values($record, '//dc:identifier'));
        $this->assertSame([$plain, "$plain  $plain"], $this->values($this->harvest('verb=ListSets'), '//o:setName'));

        foreach (['verb', 'identifier', 'metadataPrefix', 'from', 'until', 'set', 'resumptionToken', $text] as $argument) {
            $query = [...$argument === 'resumptionToken' ? [] : ['metadataPrefix' => 'oai_dc'], 'verb' => $argument === 'identifier' ? 'GetRecord' : 'ListRecords', $argument => $text];
            $answer = $this->harvest(http_build_query($query));
            $this->assertCount(1, $this->values($answer, '//o:error'), $argument);
            $this->assertSame(['error'], array_map(fn ($node) => $node->localName, iterator_to_array($answer->query('/o:OAI-PMH/*[last()]'), false)), $argument);
        }
    }

    public function test_only_what_readers_get(): void
    {
        $book = $this->book('Moss', '2026-05-01')->currentPublication;
        $offered = $this->format($book);
        $this->format($book, ['is_available' => false]);
        $this->format($book, ['is_approved' => false]);
        $this->format($this->publication());

        $this->assertSame(["oai:omp.example.org:publicationFormat/$offered->id"], $this->values($this->harvest('verb=ListIdentifiers&metadataPrefix=oai_dc'), '//o:identifier'));
        // Without a series it is in the set of the press.
        $this->assertSame(['moss'], $this->values($this->harvest('verb=ListIdentifiers&metadataPrefix=oai_dc&set=moss'), '//o:setSpec'));
    }

    public function test_a_format_that_is_not_offered_any_more_is_gone(): void
    {
        $format = $this->format($this->book('Moss', '2026-05-01', $this->series('bogs'))->currentPublication);
        $hidden = $this->format($this->publication());

        $format->update(['is_available' => false, 'is_approved' => false]);
        $hidden->update(['is_available' => false, 'is_approved' => false]);
        $this->assertSame([$format->id], $this->gone());
        $this->assertDatabaseHas('data_object_tombstones', ['set_spec' => 'moss:bogs', 'set_name' => 'Bogs']);

        $format->update(['is_available' => true, 'is_approved' => true]);
        $this->assertSame([], $this->gone());

        $format->delete();
        $this->assertSame([$format->id], $this->gone());
    }

    public function test_a_new_version_has_formats_of_its_own(): void
    {
        $first = $this->book('Moss', '2026-05-01')->currentPublication;
        $format = $this->format($first);

        $second = app(CreateVersion::class)->handle($first, null, false, $this->manager, app(ContentsOfVersion::class)->copy(...));
        app(PublishPublication::class)->handle($second, $this->manager);
        $copy = $second->publicationFormats()->firstOrFail();
        $this->assertSame([$format->id], $this->gone());

        app(UnpublishPublication::class)->handle($second->refresh(), $this->manager);
        $this->assertSame([$copy->id], $this->gone());

        app(UnpublishPublication::class)->handle($first->refresh(), $this->manager);
        $this->assertEqualsCanonicalizing([$format->id, $copy->id], $this->gone());
    }

    public function test_a_press_goes_offline_comes_back_and_is_deleted(): void
    {
        $format = $this->format($this->book('Moss', '2026-05-01')->currentPublication);

        $this->press->forceFill(['enabled' => false])->save();
        event(new ContextAvailabilityChanged($this->press));
        $this->assertSame([$format->id], $this->gone('index'));

        $this->press->forceFill(['enabled' => true])->save();
        event(new ContextAvailabilityChanged($this->press));
        $this->assertSame([], $this->gone('index'));

        app(DeleteContext::class)->handle($this->press);
        $this->assertSame([$format->id], $this->gone('index'));
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $add = function () {
            $book = $this->book('Moss', '2026-05-01')->currentPublication;
            Contributor::factory()->for($book)->create();
            IdentificationCode::create(['publication_format_id' => $this->format($book)->id, 'code' => '15', 'value' => '1']);
        };
        $count = fn () => count($this->queriesOf(fn () => $this->harvest('verb=ListRecords&metadataPrefix=oai_dc')));
        $add();
        $count();
        $one = $count();
        $add();
        $add();

        $this->assertSame($one, $count());
    }

    /** @param array<string, mixed> $values */
    private function format(Publication $book, array $values = []): PublicationFormat
    {
        return PublicationFormat::create([
            'publication_id' => $book->id, 'name' => ['en' => 'PDF'], 'entry_key' => PublicationFormat::DIGITAL,
            'is_available' => true, 'is_approved' => true, 'seq' => 1, ...$values,
        ])->fresh();
    }

    /** @return list<int> the numbers of the formats that are deleted */
    private function gone(string $path = 'moss'): array
    {
        return array_map(
            fn (string $identifier) => (int) substr($identifier, strlen('oai:omp.example.org:publicationFormat/')),
            $this->values($this->harvest('verb=ListIdentifiers&metadataPrefix=oai_dc', $path), "//o:header[@status='deleted']/o:identifier"),
        );
    }
}
