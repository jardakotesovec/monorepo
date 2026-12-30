<?php

namespace Tests\Feature\Business;

use App\Enums\IssueAccess;
use App\Enums\PublicationAccess;
use App\Models\Issue;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Routing\Middleware\ThrottleRequests;
use PHPUnit\Framework\Attributes\TestWith;
use Pkp\Core\Actions\Contexts\DeleteContext;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Events\ContextAvailabilityChanged;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Extensions\Contracts\OaiFormat;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\Tombstone;
use Pkp\Core\Package;
use Pkp\Core\Support\Term;
use Pkp\Core\Testing\ReadsOai;
use Pkp\Core\Xml\XmlDocument;
use Pkp\Galleys\Galley;
use Tests\RefreshDatabase;
use Tests\TestCase;
use XSLTProcessor;

final class OaiTest extends TestCase
{
    use ReadsOai, RefreshDatabase;

    private Journal $journal;

    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2025-06-01 12:00:00');
        $this->createSite();
        config(['pkp.oai.repository_id' => 'ojs.example.org']);
        $this->journal = Journal::factory()->create([
            'path' => 'turtles', 'name' => ['en' => 'Journal of Turtles & Co'], 'publishing_mode' => PublishingMode::OpenAccess,
            'contact_email' => 'editor@example.org', 'enable_dois' => true,
        ]);
        $this->section = Section::factory()->for($this->journal)->create(['title' => ['en' => 'Articles'], 'abbreviation' => ['en' => 'Ärt 1'], 'identify_type' => []]);
    }

    public function test_the_repository_introduces_itself(): void
    {
        $this->publish('Old', ['last_modified' => '2024-01-02 03:04:05']);

        $answer = $this->ask('verb=Identify');

        $this->assertSame('Journal of Turtles & Co', $answer->evaluate('string(//o:repositoryName)'));
        $this->assertSame(url('/').'/turtles/oai', $answer->evaluate('string(//o:baseURL)'));
        $this->assertSame('editor@example.org', $answer->evaluate('string(//o:adminEmail)'));
        $this->assertSame('2024-01-02T03:04:05Z', $answer->evaluate('string(//o:earliestDatestamp)'));
        $this->assertSame('persistent', $answer->evaluate('string(//o:deletedRecord)'));
        $this->assertSame('2025-06-01T12:00:00Z', $answer->evaluate('string(//o:responseDate)'));
        $this->assertSame('Identify', $answer->evaluate('string(//o:request/@verb)'));
        $this->assertSame('ojs.example.org', $answer->evaluate('string(//*[local-name()="repositoryIdentifier"])'));
        $this->assertSame('Open Journal Systems', $answer->evaluate('string(//*[local-name()="toolkit"]/*[local-name()="title"])'));
    }

    public function test_what_cannot_be_answered(): void
    {
        $this->publish('Article');
        $id = 'oai:ojs.example.org:article/';

        foreach ([
            '' => 'badVerb',
            'verb=Delete' => 'badVerb',
            'verb=Identify&verb=Identify' => 'badVerb',
            'verb=Identify&set=turtles' => 'badArgument',
            'verb=ListRecords' => 'badArgument',
            'verb=ListRecords&metadataPrefix=oai_dc&metadataPrefix=oai_dc' => 'badArgument',
            'verb=ListRecords&metadataPrefix=oai_dc&resumptionToken=x' => 'badArgument',
            'verb=ListRecords&resumptionToken=x' => 'badResumptionToken',
            'verb=ListSets&resumptionToken=x' => 'badResumptionToken',
            'verb=ListRecords&metadataPrefix=mods' => 'cannotDisseminateFormat',
            'verb=ListRecords&metadataPrefix=oai_dc&set=other' => 'noRecordsMatch',
            'verb=ListRecords&metadataPrefix=oai_dc&from=2030-01-01' => 'noRecordsMatch',
            'verb=ListRecords&metadataPrefix=oai_dc&from=2025-02-30' => 'badArgument',
            'verb=ListRecords&metadataPrefix=oai_dc&from=2025-02' => 'badArgument',
            'verb=ListRecords&metadataPrefix=oai_dc&from=%00' => 'badArgument',
            'verb=ListRecords&metadataPrefix=oai_dc&from=2025-02-01T25:00:00Z' => 'badArgument',
            'verb=ListRecords&metadataPrefix=oai_dc&from=2025-02-01&until=2025-02-01T00:00:00Z' => 'badArgument',
            'verb=ListRecords&metadataPrefix=oai_dc&from=2025-02-02&until=2025-02-01' => 'badArgument',
            'verb=GetRecord&metadataPrefix=oai_dc' => 'badArgument',
            "verb=GetRecord&metadataPrefix=oai_dc&identifier={$id}999999" => 'idDoesNotExist',
            "verb=GetRecord&metadataPrefix=oai_dc&identifier={$id}0" => 'idDoesNotExist',
            "verb=GetRecord&metadataPrefix=oai_dc&identifier={$id}2abc" => 'badArgument',
            'verb=GetRecord&metadataPrefix=oai_dc&identifier=%22%3E%00nonsense' => 'badArgument',
            "verb=ListMetadataFormats&identifier={$id}999999" => 'idDoesNotExist',
            "verb=ListMetadataFormats&identifier={$id}2abc" => 'idDoesNotExist',
        ] as $query => $error) {
            $this->assertSame($error, $this->ask($query)->evaluate('string(//o:error/@code)'), $query);
        }

        foreach ([
            'verb=ListRecords' => 'Missing metadataPrefix parameter',
            'verb=ListSets&metadataPrefix=oai_dc' => 'metadataPrefix is an illegal parameter',
            'verb=ListRecords&resumptionToken=x&metadataPrefix=oai_dc' => 'metadataPrefix is an illegal parameter',
            'verb=ListRecords&metadataPrefix=oai_dc&set=a&set=b' => 'Multiple values are not allowed for the set parameter',
            'verb=ListRecords&metadataPrefix=oai_dc&until=2025/01/02' => 'Illegal until parameter',
        ] as $query => $message) {
            $this->assertSame($message, $this->ask($query)->evaluate('string(//o:error)'), $query);
        }
    }

    /** @param non-empty-string $value */
    #[TestWith(['<record a="1">'])]
    #[TestWith(["]]> & ' \" <!-- &amp; <?xml"])]
    #[TestWith([' '])]
    public function test_what_the_request_sends_stays_text(string $value): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $id = $this->publish('Article')->submission_id;
        $sent = rawurlencode($value);
        $of = fn (string $verb, string ...$others) => ["verb=$verb&$sent=1", ...array_map(fn (string $other) => "verb=$verb&$other$sent", $others)];

        foreach ([
            "verb=$sent", "$sent=$sent",
            ...$of('Identify', 'from='),
            ...$of('ListMetadataFormats', 'identifier=', 'identifier=oai:ojs.example.org:article/'),
            ...$of('ListSets', 'resumptionToken='),
            ...$of('GetRecord', 'metadataPrefix=oai_dc&identifier=', "identifier=oai:ojs.example.org:article/$id&metadataPrefix="),
            ...$of('ListRecords', 'resumptionToken=', 'metadataPrefix=', ...array_map(fn (string $name) => "metadataPrefix=oai_dc&$name=", ['from', 'until', 'set'])),
            ...$of('ListIdentifiers', 'resumptionToken=', 'metadataPrefix=', ...array_map(fn (string $name) => "metadataPrefix=oai_dc&$name=", ['from', 'until', 'set'])),
        ] as $query) {
            $answer = $this->ask($query);

            $this->assertSame(1, $answer->query('/o:OAI-PMH/o:error')->length, $query);
            $this->assertSame(['responseDate', 'request', 'error'], $this->childrenOf($answer), $query);
        }

        $this->assertSame("$value is an illegal parameter", $this->ask("verb=Identify&$sent=1")->evaluate('string(//o:error)'));
    }

    public function test_what_the_journal_has_stays_text(): void
    {
        $value = "]]> & ' \" 1<2 < 3";
        $html = e($value);
        $this->journal->update(['name' => ['en' => $value], 'publisher_institution' => $value]);
        $this->section->update(['title' => ['en' => $value], 'identify_type' => ['en' => $value]]);
        $issue = Issue::factory()->published()->for($this->journal)->create(['title' => ['en' => $value], 'show_title' => true]);
        $article = $this->publish($html, [
            'subtitle' => ['en' => $html], 'abstract' => ['en' => $html], 'issue_id' => $issue->id, 'pages' => $value, 'copyright_holder' => ['en' => $value], 'coverage' => ['en' => $value],
            'keywords' => ['en' => [new Term($value)]], 'subjects' => ['en' => [new Term($value)]], 'supporting_agencies' => ['en' => [new Term($value)]],
        ]);
        $contributor = Contributor::factory()->for($article)->create(['given_name' => ['en' => $value], 'family_name' => ['en' => $value]]);
        Affiliation::factory()->for($contributor)->create(['ror' => null, 'name' => ['en' => $value]]);

        $record = $this->ask('verb=ListRecords&metadataPrefix=oai_dc');
        $this->assertSame("$value: $value", $record->evaluate('string(//dc:title)'));
        $this->assertSame("$value, $value", $record->evaluate('string(//dc:creator)'));
        $this->assertSame($value, $record->evaluate('string(//dc:description)'));
        $this->assertSame($value, $record->evaluate('string(//dc:publisher)'));
        $this->assertSame([$value], array_values(array_unique($this->values($record, '//dc:subject'))));

        foreach (['marcxml', 'oai_marc'] as $format) {
            $record = $this->ask("verb=ListRecords&metadataPrefix=$format");
            $this->assertSame(1, $record->query('//*[local-name()="record" and not(ancestor::o:metadata)]')->length, $format);
            $this->assertStringContainsString($value, $record->evaluate('string(//o:metadata)'), $format);
        }

        $this->assertSame($value, $this->ask('verb=Identify')->evaluate('string(//o:repositoryName)'));
        $this->assertContains($value, $this->values($this->ask('verb=ListSets'), '//o:setName'));

        $article->update(['status' => PublicationStatus::Queued]);
        event(new PublicationUnpublished($article, PublicationStatus::Published, true, null));
        $this->section->delete();
        $this->assertSame($value, $this->ask('verb=ListSets')->evaluate('string(//o:set[o:setSpec = "turtles:Art1"]/o:setName)'));
    }

    /** @return list<string> */
    private function childrenOf(DOMXPath $answer): array
    {
        return array_map(fn ($node) => $node->localName, iterator_to_array($answer->query('/o:OAI-PMH/*'), false));
    }

    public function test_the_page_for_browsers(): void
    {
        config(['pkp.oai.max_records' => 1]);
        $id = $this->publish('A')->submission_id;
        $this->publish('B');
        $style = new DOMDocument;
        $style->load(Package::path('resources/oai2.xsl'));
        $processor = new XSLTProcessor;
        $processor->importStylesheet($style);
        $page = fn (string $query) => (string) $processor->transformToXml($this->ask($query)->document);
        $token = $this->ask('verb=ListRecords&metadataPrefix=oai_dc')->evaluate('string(//o:resumptionToken)');

        $this->assertStringContainsString('There are more results.', $page('verb=ListRecords&metadataPrefix=oai_dc'));
        $this->assertStringNotContainsString('There are more results.', $page("verb=ListRecords&resumptionToken=$token"));

        $formats = $page("verb=ListMetadataFormats&identifier=oai:ojs.example.org:article/$id");
        $this->assertStringContainsString('formats available for the record', $formats);
        $this->assertStringContainsString("?verb=GetRecord&amp;metadataPrefix=marcxml&amp;identifier=oai:ojs.example.org:article/$id", $formats);
    }

    public function test_dublin_core(): void
    {
        $issue = Issue::factory()->published()->for($this->journal)->create(['volume' => 3, 'number' => '2', 'year' => 2025, 'show_volume' => true, 'show_number' => true, 'show_year' => true, 'show_title' => true, 'title' => ['en' => 'Shells & <Storms>']]);
        $article = $this->publish('Turtles <i>in</i> the wild', [
            'prefix' => ['en' => 'The'], 'title' => ['en' => 'Turtles <i>in</i> the wild', 'fr_CA' => 'Les tortues'], 'abstract' => ['en' => "<p>Slow &amp; steady\u{1}</p>"], 'issue_id' => $issue->id, 'pages' => '1-9',
            'keywords' => ['en' => [new Term('Turtles')]], 'supporting_agencies' => ['en' => [new Term('Turtle Fund')]],
            'copyright_holder' => ['en' => 'Ada'], 'copyright_year' => 2025, 'license_url' => 'https://creativecommons.org/licenses/by/4.0', 'url_path' => 'turtles-wild',
            'doi_id' => Doi::factory()->for($this->journal)->create(['doi' => '10.1234/a'])->id,
        ]);
        Contributor::factory()->for($article)->create(['given_name' => ['en' => 'Ada'], 'family_name' => ['en' => 'Lovelace'], 'preferred_public_name' => ['en' => 'A. L.']]);
        $galley = Galley::factory()->for($article)->create(['locale' => 'en', 'url_path' => null]);

        $answer = $this->ask("verb=GetRecord&metadataPrefix=oai_dc&identifier=oai:ojs.example.org:article/$article->submission_id");

        $this->assertSame('turtles:Art1', $answer->evaluate('string(//o:setSpec)'));
        $this->assertSame(['The Turtles in the wild', 'Les tortues'], $this->values($answer, '//dc:title'));
        $this->assertSame('fr-CA', $answer->evaluate('string(//dc:title[2]/@xml:lang)'));
        $this->assertSame(['Lovelace, Ada'], $this->values($answer, '//dc:creator'));
        $this->assertSame(['Turtles'], $this->values($answer, '//dc:subject'));
        $this->assertSame(['Slow & steady'], $this->values($answer, '//dc:description'));
        $this->assertSame(['Turtle Fund'], $this->values($answer, '//dc:contributor'));
        $this->assertSame(['2025-01-01'], $this->values($answer, '//dc:date'));
        $this->assertSame(['info:eu-repo/semantics/article', 'Peer-reviewed Article', 'info:eu-repo/semantics/publishedVersion'], $this->values($answer, '//dc:type'));
        $this->assertSame([url('/').'/turtles/article/view/turtles-wild', '10.1234/a'], $this->values($answer, '//dc:identifier'));
        $this->assertSame('Journal of Turtles & Co; Vol. 3 No. 2 (2025): Shells & <Storms>; 1-9', $answer->evaluate('string(//dc:source)'));
        $this->assertSame([url('/')."/turtles/article/view/turtles-wild/$galley->id"], $this->values($answer, '//dc:relation'));
        $this->assertSame(['Copyright (c) 2025 Ada', 'https://creativecommons.org/licenses/by/4.0'], $this->values($answer, '//dc:rights'));
        $this->assertSame(['en'], $this->values($answer, '//dc:language'));
    }

    public function test_the_type_and_the_version_are_what_they_are(): void
    {
        $this->section->update(['meta_reviewed' => false]);
        $this->publish('Editorial', ['version_stage' => VersionStage::AuthorOriginal]);

        $this->assertSame(
            ['info:eu-repo/semantics/article', 'info:eu-repo/semantics/submittedVersion'],
            $this->values($this->ask('verb=ListRecords&metadataPrefix=oai_dc'), '//dc:type'),
        );
    }

    public function test_marc_follows_its_schema(): void
    {
        $article = $this->publish('Turtles', ['subtitle' => ['en' => 'A Study'], 'subjects' => ['en' => [new Term('Reptiles')]], 'doi_id' => Doi::factory()->for($this->journal)->create(['doi' => '10.1234/a'])->id]);
        $contributor = Contributor::factory()->for($article)->create(['given_name' => ['en' => 'Ada'], 'family_name' => ['en' => 'Lovelace']]);
        Affiliation::factory()->for($contributor)->create(['ror' => null, 'name' => ['en' => 'University of X']]);

        $answer = $this->ask('verb=ListRecords&metadataPrefix=marcxml');
        $answer->registerNamespace('m', 'http://www.loc.gov/MARC21/slim');
        $field = fn (string $tag, string $code) => $answer->evaluate("string(//m:datafield[@tag='$tag']/m:subfield[@code='$code'])");

        $this->assertMatchesRegularExpression('/^([\d ]{5})[\dA-Za-z ][\dA-Za-z][\dA-Za-z ]{3}(2| )(2| )[\d ]{5}[\dA-Za-z ]{3}(4500|    )$/', $answer->evaluate('string(//m:leader)'));
        $this->assertSame('250101s2025    xx                  eng  ', $answer->evaluate("string(//m:controlfield[@tag='008'])"));
        $this->assertSame('10.1234/a', $field('024', 'a'));
        $this->assertSame('Lovelace, Ada', $field('100', 'a'));
        $this->assertSame('University of X', $field('100', 'u'));
        $this->assertSame('Turtles', $field('245', 'a'));
        $this->assertSame('A Study', $field('245', 'b'));
        $this->assertSame('Reptiles', $field('653', 'a'));
        $this->assertSame('Journal of Turtles & Co', $field('773', 't'));
        $this->assertSame(url('/')."/turtles/article/view/$article->submission_id", $answer->evaluate("string(//m:datafield[@tag='856'][@ind1='4']/m:subfield[@code='u'])"));

        foreach ($answer->query('//m:datafield') as $datafield) {
            $this->assertInstanceOf(DOMElement::class, $datafield);
            $this->assertMatchesRegularExpression('/^[\da-z ]$/', $datafield->getAttribute('ind1'));
            $this->assertMatchesRegularExpression('/^[\da-z ]$/', $datafield->getAttribute('ind2'));
        }

        $answer = $this->ask('verb=ListRecords&metadataPrefix=oai_marc');
        $answer->registerNamespace('m', 'http://www.openarchives.org/OAI/1.1/oai_marc');
        $this->assertSame('10.1234/a', $answer->evaluate("string(//m:varfield[@id='024']/m:subfield[@label='a'])"));
        $this->assertMatchesRegularExpression('/^".{40}"$/', $answer->evaluate("string(//m:fixfield[@id='008'])"));
        $this->assertSame(0, $answer->query('//m:subfield[not(@label)]')->length);
    }

    public function test_only_what_is_online(): void
    {
        $this->publish('Online');
        Submission::factory()->for($this->journal)->create();
        $hidden = fn (array $attributes) => $this->publish('Hidden', [], $journal = Journal::factory()->create($attributes), Section::factory()->for($journal)->create());
        $hidden(['enabled' => false]);
        $hidden(['enable_oai' => false]);
        $other = $hidden(['publishing_mode' => PublishingMode::Subscription, 'path' => 'other']);

        $this->assertSame(['Online'], $this->values($this->ask('verb=ListRecords&metadataPrefix=oai_dc'), '//dc:title'));
        $this->assertSame(['Online', 'Hidden'], $this->values($this->ask('verb=ListRecords&metadataPrefix=oai_dc', 'index'), '//dc:title'));
        $this->assertSame(['Hidden'], $this->values($this->ask('verb=ListRecords&metadataPrefix=oai_dc&set=other', 'index'), '//dc:title'));
        $this->assertSame('idDoesNotExist', $this->ask("verb=GetRecord&metadataPrefix=oai_dc&identifier=oai:ojs.example.org:article/$other->submission_id")->evaluate('string(//o:error/@code)'));

        config(['pkp.oai.enabled' => false]);
        $this->get('/index/oai?verb=Identify')->assertNotFound();
    }

    public function test_a_journal_that_is_not_harvested(): void
    {
        $gone = $this->publish('Gone');
        $online = "verb=GetRecord&metadataPrefix=oai_dc&identifier=oai:ojs.example.org:article/{$this->publish('Online')->submission_id}";
        $gone->update(['status' => PublicationStatus::Queued]);
        event(new PublicationUnpublished($gone, PublicationStatus::Published, true, null));
        $this->journal->forceFill(['enable_oai' => false])->save();

        foreach (['turtles', 'index'] as $path) {
            $this->assertSame('idDoesNotExist', $this->ask($online, $path)->evaluate('string(//o:error/@code)'));
            $this->assertSame(['deleted'], $this->values($this->ask('verb=ListIdentifiers&metadataPrefix=oai_dc', $path), '//o:header/@status'));
            $this->assertSame(['turtles', 'turtles:Art1'], array_slice($this->values($this->ask('verb=ListSets', $path), '//o:setSpec'), 1));
        }

        $this->assertSame('Journal of Turtles & Co', $this->ask('verb=Identify')->evaluate('string(//o:repositoryName)'));
    }

    public function test_what_happens_meanwhile_is_right_when_it_is_harvested_again(): void
    {
        $article = $this->publish('Article');
        $this->journal->forceFill(['enable_oai' => false])->save();

        foreach ([false, true] as $isEnabled) {
            $this->journal->forceFill(['enabled' => $isEnabled])->save();
            event(new ContextAvailabilityChanged($this->journal));
        }

        // An earlier version has taken the place of the one that went offline.
        event(new PublicationUnpublished($article, PublicationStatus::Published, true, null));
        $this->journal->forceFill(['enable_oai' => true])->save();

        $answer = $this->ask('verb=ListIdentifiers&metadataPrefix=oai_dc');
        $this->assertSame(["oai:ojs.example.org:article/$article->submission_id"], $this->values($answer, '//o:identifier'));
        $this->assertSame([], $this->values($answer, '//o:header/@status'));
    }

    public function test_harvesters_are_guests(): void
    {
        $this->publish('Article');

        foreach ([['restrict_site_access' => true], ['restrict_site_access' => false, 'enabled' => false]] as $closed) {
            $this->journal->forceFill($closed)->save();
            $this->get('/turtles/oai?verb=ListRecords&metadataPrefix=oai_dc')->assertRedirect('/turtles/login');
        }
    }

    public function test_a_journal_that_does_not_publish_here_has_no_addresses(): void
    {
        $article = $this->publish('On paper', ['doi_id' => Doi::factory()->for($this->journal)->create(['doi' => '10.1234/a'])->id]);
        Galley::factory()->for($article)->create();
        $this->journal->update(['publishing_mode' => PublishingMode::None]);
        $answer = $this->ask('verb=ListRecords&metadataPrefix=oai_dc');

        $this->assertSame(['On paper'], $this->values($answer, '//dc:title'));
        $this->assertSame(['10.1234/a'], $this->values($answer, '//dc:identifier'));
        $this->assertSame([], $this->values($answer, '//dc:relation'));
        $this->assertStringNotContainsString('/article/view/', $this->ask('verb=ListRecords&metadataPrefix=marcxml')->document->textContent);
    }

    public function test_dates_are_inclusive_and_in_utc(): void
    {
        $this->publish('A', ['last_modified' => '2025-02-01 00:00:00']);
        $this->publish('B', ['last_modified' => '2025-02-01 23:59:59']);
        $this->publish('C', ['last_modified' => '2025-02-02 00:00:00']);
        $titles = fn (string $query) => $this->values($this->ask("verb=ListRecords&metadataPrefix=oai_dc&$query"), '//dc:title');

        $this->assertSame(['A', 'B'], $titles('from=2025-02-01&until=2025-02-01'));
        $this->assertSame(['B', 'C'], $titles('from=2025-02-01T00:00:01Z'));
        $this->assertSame(['A', 'B', 'C'], $titles('until=2025-02-02T00:00:00Z'));
    }

    public function test_a_long_list_goes_on_even_if_something_changes(): void
    {
        config(['pkp.oai.max_records' => 2]);
        $articles = array_map(fn (string $title) => $this->publish($title), ['A', 'B', 'C']);
        Tombstone::factory()->create(['data_object_id' => 5000, 'set_spec' => 'turtles:OLD', 'set_name' => 'Old', 'oai_identifier' => 'oai:ojs.example.org:article/5000'])
            ->setObjects()->make()->source()->associate($this->journal)->save();

        $first = $this->ask('verb=ListRecords&metadataPrefix=oai_dc');
        $this->assertSame(['A', 'B'], $this->values($first, '//dc:title'));
        $token = $first->evaluate('string(//o:resumptionToken)');
        $this->assertSame('4', $first->evaluate('string(//o:resumptionToken/@completeListSize)'));
        $this->assertSame('0', $first->evaluate('string(//o:resumptionToken/@cursor)'));
        $this->assertSame('2025-06-02T12:00:00Z', $first->evaluate('string(//o:resumptionToken/@expirationDate)'));

        // With offsets, C would be on the first page now, and nobody would tell.
        $articles[0]->update(['status' => PublicationStatus::Queued]);

        foreach ([1, 2] as $again) {
            $second = $this->ask("verb=ListRecords&resumptionToken=$token");
            $this->assertSame(['C'], $this->values($second, '//dc:title'));
            $this->assertSame('oai:ojs.example.org:article/5000', $second->evaluate("string(//o:header[@status='deleted']/o:identifier)"));
            $this->assertSame('', $second->evaluate('string(//o:resumptionToken)'));
            $this->assertSame('2', $second->evaluate('string(//o:resumptionToken/@cursor)'));
        }

        $this->assertSame('badResumptionToken', $this->ask("verb=ListIdentifiers&resumptionToken=$token")->evaluate('string(//o:error/@code)'));
        $this->assertSame('badResumptionToken', $this->ask("verb=ListRecords&resumptionToken=$token", 'index')->evaluate('string(//o:error/@code)'));
        $this->travel(25)->hours();
        $this->assertSame('badResumptionToken', $this->ask("verb=ListRecords&resumptionToken=$token")->evaluate('string(//o:error/@code)'));
    }

    public function test_sets(): void
    {
        config(['pkp.oai.max_records' => 2]);
        $twin = Section::factory()->for($this->journal)->create(['title' => ['en' => 'Same'], 'abbreviation' => ['en' => 'Art1']]);
        $nameless = Section::factory()->for($this->journal)->create(['title' => ['en' => 'Кириллица'], 'abbreviation' => ['en' => '→']]);
        $zero = Section::factory()->for($this->journal)->create(['title' => ['en' => 'Zero'], 'abbreviation' => ['en' => '0']]);
        Section::factory()->for($this->journal)->create(['title' => ['en' => 'Notes'], 'abbreviation' => ['en' => '0', 'fr_CA' => 'ZF']]);
        Tombstone::factory()->create(['set_spec' => 'turtles:OLD', 'set_name' => 'Old', 'data_object_id' => 5000])->setObjects()->make()->source()->associate($this->journal)->save();
        $this->publish('One');
        $this->publish('Two', ['section_id' => $twin->id]);
        $this->publish('Three', ['section_id' => $nameless->id]);

        $sets = [];

        for ($query = 'verb=ListSets'; $query !== null; $query = $token === '' ? null : "verb=ListSets&resumptionToken=$token") {
            $answer = $this->ask($query);
            $token = $answer->evaluate('string(//o:resumptionToken)');
            array_push($sets, ...$this->values($answer, '//o:setSpec'));
        }

        $this->assertSame(['driver', 'turtles', 'turtles:Art1', "turtles:section-$nameless->id", "turtles:section-$zero->id", 'turtles:ZF', 'turtles:OLD'], $sets);

        $this->assertSame(['One', 'Two'], $this->values($this->ask('verb=ListRecords&metadataPrefix=oai_dc&set=turtles:Art1'), '//dc:title'));
        $this->assertSame(1, $this->ask('verb=ListIdentifiers&metadataPrefix=oai_dc&set=turtles:OLD')->query('//o:header')->length);

        $all = $this->ask('verb=ListIdentifiers&metadataPrefix=oai_dc&set=');
        $this->assertSame(4, $all->query('//o:header')->length, 'an empty set counts as none');
        $this->assertSame(0, $all->query('//o:request/@set')->length);
    }

    public function test_sets_with_names_from_version_3_3_are_still_answered(): void
    {
        $set = 'turtles:'.urlencode('مقالات أ');
        Tombstone::factory()->create(['set_spec' => $set, 'set_name' => 'مقالات', 'data_object_id' => 5000])->setObjects()->make()->source()->associate($this->journal)->save();

        // The schema does not know "%" and "+", but harvesters know the set by this name.
        $this->assertContains($set, $this->values($this->ask('verb=ListSets', hasSchema: false), '//o:setSpec'));
        $this->assertSame([$set], $this->values($this->ask('verb=ListIdentifiers&metadataPrefix=oai_dc&set='.urlencode($set), hasSchema: false), '//o:setSpec'));
    }

    public function test_the_set_of_what_everybody_can_read(): void
    {
        $open = $this->publish('Open');
        Galley::factory()->for($open)->create();
        $this->publish('Without a file');

        $this->assertSame(['Open'], $this->openTitles());
        $this->assertSame(['turtles:Art1', 'driver', 'turtles:Art1'], $this->values($this->ask('verb=ListIdentifiers&metadataPrefix=oai_dc'), '//o:setSpec'));

        $this->journal->update(['publishing_mode' => PublishingMode::Subscription]);
        $this->assertSame([], $this->openTitles());

        $issue = Issue::factory()->published()->for($this->journal)->create(['access_status' => IssueAccess::Subscription, 'open_access_date' => now()->addDay()]);
        $open->update(['issue_id' => $issue->id]);
        $this->assertSame([], $this->openTitles());
        $issue->update(['open_access_date' => now()->subDay()]);
        $this->assertSame(['Open'], $this->openTitles());
        $issue->update(['open_access_date' => null]);
        $open->update(['access_status' => PublicationAccess::Open]);
        $this->assertSame(['Open'], $this->openTitles());

        $open->update(['status' => PublicationStatus::Queued]);
        event(new PublicationUnpublished($open, PublicationStatus::Published, true, null));
        $gone = $this->ask('verb=ListIdentifiers&metadataPrefix=oai_dc&set=driver');
        $this->assertSame(['deleted'], $this->values($gone, '//o:header/@status'));
        $this->assertSame(['turtles:Art1', 'driver'], $this->values($gone, '//o:setSpec'));

        $open->update(['status' => PublicationStatus::Published]);
        event(new PublicationPublished($open->refresh(), null));
        $this->journal->update(['restrict_work_access' => true]);
        $this->assertSame([], $this->openTitles());
    }

    public function test_versions_with_dois_have_records_of_their_own(): void
    {
        $this->journal->forceFill(['doi_versioning' => true])->save();
        $first = $this->publish('First', ['version_stage' => VersionStage::VersionOfRecord, 'version_major' => 1, 'version_minor' => 0]);
        $version = fn (string $title, int $major, int $minor) => Publication::factory()->for($first->submission)->create([
            'title' => ['en' => $title], 'status' => PublicationStatus::Published, 'date_published' => '2025-01-01', 'section_id' => $this->section->id,
            'version_stage' => VersionStage::VersionOfRecord, 'version_major' => $major, 'version_minor' => $minor,
        ]);
        $corrected = $version('Corrected', 1, 1);
        $second = $version('Second', 2, 0);
        $first->submission->update(['current_publication_id' => $second->id]);
        $id = "oai:ojs.example.org:article/$first->submission_id";

        $answer = $this->ask('verb=ListRecords&metadataPrefix=oai_dc');
        $this->assertSame(["$id/version/VoR/1", $id], $this->values($answer, '//o:header/o:identifier'));
        $this->assertSame(['Corrected', 'Second'], $this->values($answer, '//dc:title'));
        $this->assertSame([url('/')."/turtles/article/view/$first->submission_id/version/$corrected->id", url('/')."/turtles/article/view/$first->submission_id"], $this->values($answer, '//dc:identifier'));
        $this->assertSame([url('/')."/turtles/article/view/$first->submission_id/version/$corrected->id"], $this->values($answer, '//dc:relation'));
        $this->assertSame('idDoesNotExist', $this->ask("verb=GetRecord&metadataPrefix=oai_dc&identifier=$id/version/VoR/2")->evaluate('string(//o:error/@code)'));

        // The first version is the current one again, so its own record is gone.
        $second->update(['status' => PublicationStatus::Queued]);
        $first->submission->update(['current_publication_id' => $corrected->id]);
        event(new PublicationUnpublished($second, PublicationStatus::Published, true, null));
        $this->assertSame(["$id/version/VoR/1"], Tombstone::query()->pluck('oai_identifier')->all());

        $second->update(['status' => PublicationStatus::Published]);
        $first->submission->update(['current_publication_id' => $second->id]);
        event(new PublicationPublished($second->refresh(), null));
        $this->assertDatabaseCount('data_object_tombstones', 0);
    }

    public function test_harvesters_learn_what_is_gone(): void
    {
        $article = $this->publish('Article');
        $id = "oai:ojs.example.org:article/$article->submission_id";

        $article->update(['status' => PublicationStatus::Queued]);
        event(new PublicationUnpublished($article, PublicationStatus::Scheduled, false, null));
        $this->assertDatabaseCount('data_object_tombstones', 0);
        event(new PublicationUnpublished($article, PublicationStatus::Published, true, null));

        foreach (['turtles', 'index'] as $path) {
            $answer = $this->ask("verb=GetRecord&metadataPrefix=oai_dc&identifier=$id", $path);
            $this->assertSame('deleted', $answer->evaluate('string(//o:header/@status)'));
            $this->assertSame('turtles:Art1', $answer->evaluate('string(//o:setSpec)'));
            $this->assertSame(0, $answer->query('//o:metadata')->length);
            $this->assertSame([$id], $this->values($this->ask('verb=ListIdentifiers&metadataPrefix=oai_dc&set=turtles', $path), '//o:identifier'));
        }

        $this->assertSame('noMetadataFormats', $this->ask("verb=ListMetadataFormats&identifier=$id")->evaluate('string(//o:error/@code)'));

        $article->update(['status' => PublicationStatus::Published]);
        event(new PublicationPublished($article->refresh(), null));
        $this->assertDatabaseCount('data_object_tombstones', 0);
        $this->assertDatabaseCount('data_object_tombstone_oai_set_objects', 0);
    }

    public function test_a_journal_goes_offline_comes_back_and_is_deleted(): void
    {
        $article = $this->publish('Article');
        $id = "oai:ojs.example.org:article/$article->submission_id";
        $gone = fn () => $this->values($this->ask('verb=ListIdentifiers&metadataPrefix=oai_dc', 'index'), "//o:header[@status='deleted']/o:identifier");

        $this->journal->forceFill(['enabled' => false])->save();
        event(new ContextAvailabilityChanged($this->journal));
        event(new ContextAvailabilityChanged($this->journal));
        $this->assertSame([$id], $gone());

        $this->journal->forceFill(['enabled' => true])->save();
        event(new ContextAvailabilityChanged($this->journal));
        $this->assertSame([], $gone());

        app(DeleteContext::class)->handle($this->journal);
        $this->assertSame([$id], $gone());
    }

    public function test_a_plugin_adds_a_format(): void
    {
        config(['pkp.oai.max_records' => 1]);
        app(Extensions::class)->add(OaiFormat::class, TitleFormat::class);
        $this->publish('No');
        $this->publish('Yes');

        $answer = $this->ask('verb=ListRecords&metadataPrefix=title', hasSchema: false);
        $this->assertSame('Yes', $answer->evaluate('string(//*[local-name()="title"])'));
        $this->assertSame(1, $answer->query('//o:record')->length);
        $this->assertSame(['oai_dc', 'marcxml', 'oai_marc', 'title'], $this->values($this->ask('verb=ListMetadataFormats'), '//o:metadataPrefix'));
    }

    public function test_harvesters_can_post_and_get_no_session(): void
    {
        $this->publish('Article');

        $answer = $this->call('POST', '/turtles/oai', server: ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], content: 'verb=ListIdentifiers&metadataPrefix=oai_dc');

        $answer->assertOk()->assertHeader('Content-Type', 'text/xml; charset=utf-8')->assertSee('oai:ojs.example.org:article/', false);
        $this->assertSame([], $answer->headers->getCookies());

        // An uploaded text in a record cannot run a script in a browser.
        $answer->assertHeader('X-Content-Type-Options', 'nosniff');
        $policy = $answer->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'none'; script-src ".asset('oai2.xsl').';', $policy);
        $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'/", $policy);
    }

    public function test_a_journal_with_its_own_address_has_the_page_for_browsers_there(): void
    {
        config(['pkp.journal_urls' => ['turtles' => 'https://turtles.org']]);
        $answer = $this->get('https://turtles.org/oai?verb=Identify')->assertOk()->assertSee('<?xml-stylesheet type="text/xsl" href="https://turtles.org/oai2.xsl"?>', false);

        $this->assertStringContainsString('script-src https://turtles.org/oai2.xsl;', $answer->headers->get('Content-Security-Policy'));
        $this->get('https://turtles.org/oai2.xsl')->assertOk()->assertHeader('Content-Type', 'text/xsl; charset=utf-8');
    }

    public function test_addresses_have_no_language(): void
    {
        $this->journal->forceFill(['supported_locales' => ['en', 'fr_CA']])->save();
        $article = $this->publish('Article');

        $answer = $this->ask('verb=ListRecords&metadataPrefix=oai_dc');

        $this->assertStringEndsWith("/turtles/article/view/$article->submission_id", $answer->evaluate('string(//dc:identifier)'));
        $this->assertStringEndsWith('/turtles/oai', $answer->evaluate('string(//o:request)'));
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $count = fn () => count($this->queriesOf(fn () => $this->ask('verb=ListRecords&metadataPrefix=oai_dc')));
        $add = function (string $title) {
            $article = $this->publish($title, ['keywords' => ['en' => [new Term('Word')]], 'issue_id' => Issue::factory()->published()->for($this->journal)->create()->id]);
            Contributor::factory()->for($article)->create();
            Galley::factory()->for($article)->create();
        };
        $add('A');
        $count();
        $few = $count();
        $add('B');
        $add('C');

        $this->assertSame($few, $count());
    }

    /**
     * @return list<string>
     *
     * @phpstan-impure
     */
    private function openTitles(): array
    {
        return $this->values($this->ask('verb=ListRecords&metadataPrefix=oai_dc&set=driver', 'index'), '//dc:title');
    }

    /** @param bool $hasSchema the format is one of the standard */
    private function ask(string $query, string $path = 'turtles', bool $hasSchema = true): DOMXPath
    {
        $xml = (string) $this->get("/$path/oai?$query")->assertOk()->getContent();

        if ($hasSchema) {
            $this->assertSame([], XmlDocument::schemaErrors($xml, base_path('tests/fixtures/schemas/oai-response.xsd')), $query);
        }

        return $this->readOai($xml);
    }

    /** @param array<string, mixed> $values */
    private function publish(string $title, array $values = [], ?Journal $journal = null, ?Section $section = null): Publication
    {
        $submission = Submission::factory()->for($journal ?? $this->journal)->create(['last_modified' => $values['last_modified'] ?? now()]);
        $submission->currentPublication->update([
            'title' => ['en' => $title], 'status' => PublicationStatus::Published, 'date_published' => '2025-01-01', 'last_modified' => now(),
            'section_id' => ($section ?? $this->section)->id, ...$values,
        ]);

        return $submission->currentPublication;
    }
}
