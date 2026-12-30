<?php

namespace Tests\Feature;

use Pkp\Core\Actions\Contexts\DeleteContext;
use Pkp\Core\Actions\Publications\UnpublishPublication;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Events\ContextAvailabilityChanged;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Support\Term;
use Pkp\Core\Testing\ReadsOai;
use Pkp\Galleys\Galley;
use Tests\TestCase;

/** What others harvest from a server. The protocol itself is tested in OJS. */
final class OaiTest extends TestCase
{
    use ReadsOai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-01 12:00:00');
        config(['pkp.oai.repository_id' => 'ops.example.org']);
        $this->server->sections()->firstOrFail()->update(['abbreviation' => ['en' => 'PRE']]);
    }

    public function test_the_server_introduces_itself(): void
    {
        $answer = $this->harvest('verb=Identify');

        $this->assertSame('Moss Preprints', $answer->evaluate('string(//o:repositoryName)'));
        $this->assertSame('oai:ops.example.org:preprint/1', $answer->evaluate('string(//*[local-name()="sampleIdentifier"])'));
        $this->assertSame('Open Preprint Systems', $answer->evaluate('string(//*[local-name()="toolkit"]/*[local-name()="title"])'));
        $this->assertSame(['oai_dc'], $this->values($this->harvest('verb=ListMetadataFormats'), '//o:metadataPrefix'));
        $this->assertSame(['moss', 'moss:PRE'], $this->values($this->harvest('verb=ListSets'), '//o:setSpec'));
        $this->get('/oai2.xsl')->assertOk()->assertHeader('Content-Type', 'text/xsl; charset=utf-8');
    }

    public function test_a_preprint_in_dublin_core(): void
    {
        $this->server->update(['enable_dois' => true, 'publisher_institution' => 'University of Bogs']);
        $preprint = $this->putOnline([
            'subtitle' => ['en' => 'A Study'], 'keywords' => ['en' => [new Term('Bogs')]], 'supporting_agencies' => ['en' => [new Term('Moss Fund')]],
            'copyright_holder' => ['en' => 'Ambrose Vexley'], 'copyright_year' => 2026, 'license_url' => 'https://creativecommons.org/licenses/by/4.0',
            'doi_id' => Doi::factory()->for($this->server)->create(['doi' => '10.1234/a'])->id,
        ]);
        Contributor::factory()->for($preprint)->create(['given_name' => ['en' => 'Ambrose'], 'family_name' => ['en' => 'Vexley']]);
        $galley = $this->galleyOf($preprint);
        $page = "http://localhost/moss/preprint/view/$preprint->submission_id";

        $answer = $this->harvest("verb=GetRecord&metadataPrefix=oai_dc&identifier=oai:ops.example.org:preprint/$preprint->submission_id");

        foreach ([
            'title' => ['On moss: A Study'],
            'creator' => ['Vexley, Ambrose'],
            'subject' => ['Bogs'],
            'description' => ['Moss is green.'],
            'publisher' => ['Moss Preprints'],
            'contributor' => ['Moss Fund'],
            'date' => ['2026-05-01'],
            'type' => ['info:eu-repo/semantics/preprint', 'info:eu-repo/semantics/draft'],
            'identifier' => [$page, '10.1234/a'],
            'language' => ['en'],
            'source' => [],
            'relation' => ["$page/$galley->id"],
            'rights' => ['Copyright (c) 2026 Ambrose Vexley', 'https://creativecommons.org/licenses/by/4.0'],
        ] as $element => $values) {
            $this->assertSame($values, $this->values($answer, "//dc:$element"), $element);
        }
    }

    public function test_only_the_current_version_has_a_record(): void
    {
        $this->server->update(['enable_dois' => true, 'doi_versioning' => true]);
        $first = $this->putOnline(['version_stage' => 'AO', 'version_major' => 1, 'version_minor' => 0]);
        $second = $this->version($first, ['title' => ['en' => 'On more moss'], 'version_major' => 2]);
        $first->submission->update(['current_publication_id' => $second->id]);
        $id = "oai:ops.example.org:preprint/$first->submission_id";

        $answer = $this->harvest('verb=ListRecords&metadataPrefix=oai_dc');
        $this->assertSame([$id], $this->values($answer, '//o:identifier'));
        $this->assertSame(['On more moss'], $this->values($answer, '//dc:title'));
        $this->assertSame(["http://localhost/moss/preprint/view/$first->submission_id/version/$first->id"], $this->values($answer, '//dc:relation'));
        $this->assertSame('idDoesNotExist', $this->harvest("verb=GetRecord&metadataPrefix=oai_dc&identifier=$id/version/AO/1")->evaluate('string(//o:error/@code)'));
        $this->assertSame([$id], $this->values($this->harvest('verb=ListIdentifiers&metadataPrefix=oai_dc&set=moss:PRE'), '//o:identifier'));
    }

    public function test_harvesters_learn_what_is_gone(): void
    {
        $preprint = $this->putOnline();
        $id = "oai:ops.example.org:preprint/$preprint->submission_id";
        $gone = fn () => $this->values($this->harvest('verb=ListIdentifiers&metadataPrefix=oai_dc', 'index'), "//o:header[@status='deleted']/o:identifier");

        app(UnpublishPublication::class)->handle($preprint, $this->manager);
        $this->assertSame([$id], $gone());
        $this->assertDatabaseHas('data_object_tombstones', ['data_object_id' => $preprint->submission_id, 'set_spec' => 'moss:PRE', 'set_name' => 'Preprints']);

        $preprint->update(['status' => PublicationStatus::Published]);
        $this->server->forceFill(['enabled' => false])->save();
        event(new ContextAvailabilityChanged($this->server));
        $this->assertSame([$id], $gone());
        $this->server->forceFill(['enabled' => true])->save();
        event(new ContextAvailabilityChanged($this->server));
        $this->assertSame([], $gone());

        app(DeleteContext::class)->handle($this->server);
        $this->assertSame([$id], $gone());
    }

    public function test_what_a_request_sends_comes_back_as_text(): void
    {
        $bad = '<b a="1">\'&amp;]]>&';
        $all = ['verb' => 'ListRecords', 'metadataPrefix' => 'oai_dc', 'identifier' => 'oai:ops.example.org:preprint/1', 'set' => 'moss', 'from' => '2026-01-01', 'until' => '2026-12-31', 'resumptionToken' => 'x'];

        foreach (array_keys($all) as $name) {
            foreach (['ListRecords', 'ListIdentifiers', 'ListSets', 'GetRecord', 'ListMetadataFormats', 'Identify'] as $verb) {
                $answer = $this->harvest(http_build_query([...['verb' => $verb], $name => $bad]));
                $this->assertGreaterThan(0, $answer->evaluate('count(//o:error/@code)'), "$verb $name");
                $this->assertSame(0.0, $answer->evaluate('count(//*[local-name()="b"])'), "$verb $name");
            }
        }

        // One that is not known at all, and one that comes twice or as a list.
        foreach (['verb=Identify&'.urlencode($bad).'=1', 'verb=Identify&verb='.urlencode($bad), 'verb='.urlencode($bad), 'verb[]='.urlencode($bad)] as $query) {
            $answer = $this->harvest($query);
            $this->assertGreaterThan(0, $answer->evaluate('count(//o:error/@code)'), $query);
            $this->assertSame(0.0, $answer->evaluate('count(//*[local-name()="b"])'), $query);
        }
    }

    public function test_what_a_preprint_holds_comes_out_as_text(): void
    {
        $bad = '<x a="1">\'&amp;]]>&';
        // Tags are for the page, a harvester gets the words.
        $text = "'&]]>&";
        $section = $this->server->sections()->firstOrFail();
        $section->update(['title' => ['en' => "Section $bad"], 'abbreviation' => ['en' => "S$bad"], 'description' => ['en' => "About $bad"]]);
        $this->server->update(['name' => ['en' => "Server $bad"], 'publisher_institution' => "Press $bad"]);
        $preprint = $this->putOnline([
            'title' => ['en' => "On $bad"], 'subtitle' => ['en' => "Sub $bad"], 'abstract' => ['en' => "Abstract\x0B ".e($bad)], 'copyright_holder' => ['en' => "Holder $bad"], 'copyright_year' => 2026,
            'keywords' => ['en' => [new Term("Word $bad")]], 'supporting_agencies' => ['en' => [new Term("Agency $bad")]], 'license_url' => 'https://example.org/?a=1&b="2"',
        ]);
        Contributor::factory()->for($preprint)->create(['given_name' => ['en' => "Given $bad"], 'family_name' => ['en' => "Family $bad"]]);
        $this->galleyOf($preprint);

        $record = $this->harvest("verb=GetRecord&metadataPrefix=oai_dc&identifier=oai:ops.example.org:preprint/$preprint->submission_id");
        foreach ([
            'title' => ["On $text: Sub $text"], 'creator' => ["Family $text, Given $text"], 'subject' => ["Word $text"], 'description' => ["Abstract $bad"], 'publisher' => ["Server $text"],
            'contributor' => ["Agency $text"], 'rights' => ["Copyright (c) 2026 Holder $bad", 'https://example.org/?a=1&b="2"'],
        ] as $element => $values) {
            $this->assertSame($values, $this->values($record, "//dc:$element"), $element);
        }

        $sets = $this->harvest('verb=ListSets');
        $this->assertSame(["Server $text", "Section $text"], $this->values($sets, '//o:setName'));
        $set = $this->values($sets, '//o:setSpec')[1];
        $this->assertCount(1, $this->values($this->harvest('verb=ListIdentifiers&metadataPrefix=oai_dc&set='.urlencode($set)), '//o:identifier'));
        $this->assertSame("Server $text", $this->harvest('verb=Identify')->evaluate('string(//o:repositoryName)'));

        app(UnpublishPublication::class)->handle($preprint, $this->manager);
        $this->assertCount(1, $this->values($this->harvest('verb=ListRecords&metadataPrefix=oai_dc'), "//o:header[@status='deleted']/o:identifier"));
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $add = function () {
            $submission = Submission::factory()->create(['context_id' => $this->server->id]);
            $submission->currentPublication->update(['status' => PublicationStatus::Published, 'date_published' => '2026-05-01', 'section_id' => $this->server->sections()->firstOrFail()->id]);
            Contributor::factory()->for($submission->currentPublication)->create();
            $this->galleyOf($submission->currentPublication);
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
    private function putOnline(array $values = []): Publication
    {
        return tap($this->publication())->update(['status' => PublicationStatus::Published, 'date_published' => '2026-05-01', ...$values]);
    }

    /** @param array<string, mixed> $values */
    private function version(Publication $first, array $values): Publication
    {
        return Publication::factory()->for($first->submission)->create([
            'status' => PublicationStatus::Published, 'date_published' => '2026-05-02', 'section_id' => $first->section_id, 'version_stage' => 'AO', 'version_minor' => 0, ...$values,
        ]);
    }

    private function galleyOf(Publication $preprint): Galley
    {
        return Galley::create(['publication_id' => $preprint->id, 'label' => 'PDF', 'locale' => 'en', 'is_approved' => true, 'seq' => 1]);
    }
}
