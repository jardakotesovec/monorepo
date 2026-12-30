<?php

namespace Tests\Feature\ImportExport;

use App\Enums\PublicationAccess;
use App\Events\IssuePublished;
use App\Models\Issue;
use App\Models\IssueFile;
use App\Models\IssueGalley;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Jobs\UpdateSearchIndex;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\RorOrganization;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Galleys\Galley;

final class NativeXmlTest extends ToolTestCase
{
    private const string PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private const string SCHEMA = 'vendor/pkp/plugins/native/schema/ojs/native.xsd';

    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();
        $this->section = Section::factory()->for($this->journal)->create([
            'title' => ['en' => 'Research'], 'abbreviation' => ['en' => 'RES', 'fr_CA' => 'RCH'], 'policy' => ['en' => '<p>Strict</p>'], 'hide_author' => true, 'abstract_word_count' => 200, 'seq' => 3,
        ]);
    }

    // Round trip

    public function test_an_issue_moves_to_another_journal_with_everything(): void
    {
        [$issue, $submission] = $this->fullIssue();
        $issue->newQuery()->toBase()->update(['last_modified' => '2025-04-01']);
        IssueFile::query()->toBase()->update(['date_uploaded' => '2025-02-01', 'date_modified' => '2025-02-02']);
        [$path, $run] = $this->export('native', 'issues', [$issue->id]);
        $this->assertDone($run);
        $this->assertMessages([], $run);
        $this->assertEquals(['Articles' => 1, 'Issues' => 1], $run->outcome()->kinds());
        $this->assertValid($path, self::SCHEMA);
        $before = [Submission::count(), Publication::count(), Doi::count()];
        $this->freeDois();

        Event::fake([PublicationPublished::class, IssuePublished::class]);
        Queue::fake([UpdateSearchIndex::class]);
        $other = $this->newJournal('chemistry');
        $imported = $this->import('native', $path, $other);
        $this->assertDone($imported);
        $this->assertMessages([], $imported);

        // The first journal is as it was.
        $this->assertSame([$before[0] + 1, $before[1] + 2], [Submission::count(), Publication::count()]);

        $new = $other->issues()->sole();
        $this->assertSame([3, '2', 2025, true, true], [$new->volume, $new->number, $new->year, $new->published, $new->show_title]);
        $this->assertSame([['en' => 'The Small Ones'], ['en' => '<p>About them</p>'], 'small-ones'], [$new->title->all(), $new->description->all(), $new->url_path]);
        $this->assertSame($new->id, $other->refresh()->getAttribute('current_issue_id'));
        $this->assertSame('2025-03-01', $new->date_published->format('Y-m-d'));
        $this->assertSame('Physics', $new->journal_name->in('en'));
        $this->assertSame('A dot', $new->cover('en')['altText']);
        $this->assertSame(base64_decode(self::PNG), Storage::disk('public')->get("journals/$other->id/{$new->cover('en')['uploadName']}"));
        $this->assertSame(['PDF', 'whole issue'], [$new->galleys->sole()->label, Storage::disk('local')->get($new->galleys->sole()->file->path())]);
        $this->assertSame('10.1234/issue', $new->doi->doi);
        $file = $new->galleys->sole()->file;
        $this->assertSame(['2025-04-01', '2025-02-01', '2025-02-02'], array_map(fn ($date) => $date->toDateString(), [$new->last_modified, $file->date_uploaded, $file->date_modified]));

        $section = $other->sections()->where('seq', 3)->sole();
        $this->assertSame([['en' => 'RES', 'fr_CA' => 'RCH'], true, false, 200], [$section->abbreviation->all(), $section->hide_author, $section->hide_title, $section->abstract_word_count]);

        $copy = $other->submissions()->sole();
        $this->assertSame(['en', SubmissionStatus::Published, WorkflowStage::Done, ''], [$copy->locale, $copy->status, $copy->stage_id, $copy->submission_progress]);
        $this->assertSame('2024-05-06', $copy->date_submitted->format('Y-m-d'));
        [$first, $second] = $copy->publications()->orderBy('publication_id')->get()->all();
        $this->assertSame($second->id, $copy->current_publication_id);
        $this->assertSame($first->id, $second->source_publication_id);
        $this->assertSame([VersionStage::AuthorOriginal, 1, 0, null, PublicationStatus::Queued], [$first->version_stage, $first->version_major, $first->version_minor, $first->issue_id, $first->status]);
        $this->assertSame([VersionStage::VersionOfRecord, 1, 2, $new->id, PublicationStatus::Published], [$second->version_stage, $second->version_major, $second->version_minor, $second->issue_id, $second->status]);

        $original = Publication::with('termRows')->findOrFail($submission->current_publication_id);
        $second->load(['termRows', 'citations', 'contributors.roles', 'contributors.affiliations', 'galleys.submissionFile.dependentFiles.file', 'galleys.submissionFile.revisions.file', 'galleys.submissionFile.genre', 'galleys.submissionFile.file', 'galleys.doi', 'doi']);
        foreach (['title', 'subtitle', 'prefix', 'abstract', 'plain_language_summary', 'data_availability', 'funding_statement', 'coverage', 'rights', 'source', 'type', 'copyright_holder', 'journal_name'] as $text) {
            $this->assertNotEmpty($original->$text->all(), $text);
            $this->assertEquals($original->$text->all(), $second->$text->all(), $text);
        }
        foreach (['copyright_year', 'license_url', 'pages', 'publisher_id', 'url_path', 'seq', 'print_issn'] as $value) {
            $this->assertNotNull($original->$value, $value);
            $this->assertSame($original->$value, $second->$value, $value);
        }
        foreach (['keywords', 'subjects', 'disciplines', 'supporting_agencies'] as $terms) {
            $this->assertNotEmpty($original->$terms->all(), $terms);
            $this->assertEquals($original->$terms->all(), $second->$terms->all(), $terms);
        }
        $this->assertSame([PublicationAccess::Open, $section->id, '2025-03-01'], [$second->access_status, $second->section_id, $second->date_published->format('Y-m-d')]);
        $this->assertSame('10.1234/article', $second->doi->doi);
        $this->assertSame([$other->id, DoiStatus::Unregistered], [$second->doi->context_id, $second->doi->status]);
        $this->assertSame(['First <i>one</i>. https://doi.org/10.5555/abc', 'Second'], $second->citations->pluck('raw_citation')->all());
        $this->assertSame('10.5555/abc', $second->citations[0]->doi);
        $this->assertSame('Un point', $second->cover_image->in('fr_CA')['altText']);
        Storage::disk('public')->assertExists("journals/$other->id/{$second->cover_image->in('fr_CA')['uploadName']}");

        [$person, $organisation, $anonymous] = $second->contributors->all();
        $this->assertSame($person->id, $second->primary_contact_id);
        $this->assertSame([['en' => 'Lise', 'fr_CA' => 'Élise'], ['en' => 'Meitner'], 'lise@example.org', 'AT', 'https://orcid.org/0000-0002-1825-0097', null], [
            $person->given_name->all(), $person->family_name->all(), $person->email, $person->country, $person->orcid, $person->is_orcid_verified ?: null,
        ]);
        $this->assertSame(['https://ror.org/05ek4tb53', null], $person->affiliations->pluck('ror')->all());
        $this->assertSame('Home', $person->affiliations[1]->name->in('en'));
        // In the other journal the roles have other numbers.
        $this->assertSame([ContributorRoleType::Translator, $other->id], [$person->roles->sole()->contributor_role_identifier, $person->roles->sole()->context_id]);
        $this->assertSame(ContributorRoleType::Author, $organisation->roles->sole()->contributor_role_identifier);
        $this->assertFalse($organisation->include_in_browse);
        $this->assertSame([ContributorType::Organization, 'The Institute'], [$organisation->contributor_type, $organisation->organization_name->in('en')]);
        $this->assertSame([ContributorType::Anonymous, []], [$anonymous->contributor_type, $anonymous->given_name->all()]);

        [$html, $link] = $second->galleys->all();
        $this->assertSame(['HTML', 'en', true, 'html', '10.1234/galley', null], [$html->label, $html->locale, $html->is_approved, $html->url_path, $html->doi->doi, $html->remote_url]);
        $this->assertSame(['https://example.org/video', null], [$link->remote_url, $link->submission_file_id]);
        $file = $html->submissionFile;
        $this->assertSame([FileStage::Galley, $html->id, ['en' => 'full.html'], 'Article Text'], [$file->file_stage, $file->assoc_id, $file->name->all(), $file->genre->name->in('en')]);
        $this->assertSame($other->id, $file->genre->context_id);
        $this->assertSame(['old', 'new'], $file->revisions->reverse()->map(fn ($revision) => Storage::disk('local')->get($revision->file->path))->values()->all());
        $this->assertSame('new', Storage::disk('local')->get($file->file->path));
        $image = $file->dependentFiles->sole();
        $this->assertSame([['en' => 'dot.png'], 'By me', base64_decode(self::PNG)], [$image->name->all(), $image->credit, Storage::disk('local')->get($image->file->path)]);
        $manuscript = $copy->files()->where('file_stage', FileStage::Submission)->sole();
        $ready = $copy->files()->where('file_stage', FileStage::ProductionReady)->sole();
        $this->assertSame($manuscript->id, $ready->source_submission_file_id);
        // They share what is on the disk, as before.
        $this->assertSame($manuscript->file_id, $ready->file_id);
        $this->assertStringStartsWith("journals/$other->id/articles/$copy->id/", $manuscript->file->path);

        // It is no news: nothing is sent, and it is only made findable.
        Event::assertNotDispatched(PublicationPublished::class);
        Event::assertNotDispatched(IssuePublished::class);
        Mail::assertNothingOutgoing();
        Queue::assertPushed(UpdateSearchIndex::class);
        $this->assertSame(__('submission.event.imported'), __($copy->eventLog()->orderByDesc('log_id')->first()->message));
        $this->assertSame([], Storage::disk('local')->files('temp'));
    }

    public function test_an_article_finds_its_issue_again(): void
    {
        [$issue, $submission] = $this->fullIssue();
        [$path, $run] = $this->export('native', 'articles', [$submission->id]);
        $this->assertDone($run);
        $this->assertValid($path, self::SCHEMA);
        $this->freeDois();
        $other = $this->newJournal('chemistry');
        Section::factory()->for($other)->create(['abbreviation' => ['en' => 'RES']]);

        $imported = $this->import('native', $path, $other);
        $this->assertDone($imported);
        $this->assertMessages([__('plugins.importexport.native.import.warning.issueCreated', ['issue' => 'Vol. 3 No. 2 (2025): The Small Ones'])], $imported);
        $new = $other->issues()->sole();
        $this->assertFalse($new->published);
        $this->assertSame($new->id, $other->submissions()->sole()->currentPublication->issue_id);

        // The second time it is there.
        $again = $this->import('native', $path, $other);
        $this->assertDone($again);
        $this->assertSame(1, $other->issues()->count());
        $this->assertSame(2, $new->submissions()->distinct()->count('submissions.submission_id'));
    }

    public function test_all_articles_take_the_same_number_of_queries(): void
    {
        [, $submission] = $this->fullIssue();
        $count = function () {
            $queries = 0;
            Event::listen(QueryExecuted::class, function () use (&$queries) {
                $queries++;
            });
            $this->export('native', 'articles');

            return $queries;
        };
        $one = $count();
        $this->journal->sections()->update(['seq' => 1]);
        for ($i = 0; $i < 5; $i++) {
            $copy = Submission::factory()->for($this->journal)->create();
            Contributor::factory()->count(3)->create(['publication_id' => Publication::factory()->for($copy)->create(['section_id' => $this->section->id])->id]);
        }

        $this->assertLessThanOrEqual($one + 2, $count() / 2);
    }

    // What an import must not touch

    public function test_a_doi_that_is_in_use_is_not_taken_away(): void
    {
        [$issue, $submission] = $this->fullIssue();
        [$path] = $this->export('native', 'issues', [$issue->id]);
        $dois = Doi::query()->orderBy('doi_id')->get()->toArray();
        $other = $this->newJournal('chemistry');

        $run = $this->import('native', $path, $other);
        $this->assertDone($run);
        $this->assertMessages(array_map(
            fn (string $doi) => __('plugins.importexport.native.import.warning.doiInUse', ['doi' => $doi]),
            ['10.1234/issue', '10.1234/article', '10.1234/galley'],
        ), $run);
        $this->assertSame($dois, Doi::query()->orderBy('doi_id')->get()->toArray());
        $this->assertNull($other->submissions()->sole()->currentPublication->doi_id);

        // Also when it comes into the same journal a second time.
        $again = $this->import('native', $path);
        $this->assertDone($again);
        $this->assertSame(1, $submission->currentPublication->doi->publications()->count());
        $this->assertContains(__('plugins.importexport.native.import.error.issueIdentificationDuplicate', ['issueId' => $issue->id, 'issueIdentification' => 'Vol. 3 No. 2 (2025): The Small Ones']), array_column($again->outcome()->messages(), 'text'));
        $this->assertContains(__('plugins.importexport.native.import.warning.pathInUse', ['path' => 'small']), array_column($again->outcome()->messages(), 'text'));
        $this->assertSame(1, $this->journal->issues()->count());
        $this->assertSame(2, $this->journal->submissions()->count());
    }

    public function test_urns_move_along(): void
    {
        [$issue, $submission] = $this->fullIssue();
        $other = $this->newJournal('chemistry');
        $this->enablePlugin('urn', $this->journal);
        $this->enablePlugin('urn', $other);
        $article = $submission->currentPublication;
        [$galley] = $article->galleys;
        $issue->forceFill(['urn' => 'urn:nbn:de:issue'])->save();
        $article->forceFill(['urn' => 'urn:nbn:de:article'])->save();
        $galley->forceFill(['urn' => 'urn:nbn:de:galley'])->save();

        [$path] = $this->export('native', 'issues', [$issue->id]);
        $this->assertValid($path, self::SCHEMA);
        $this->freeDois();
        $run = $this->import('native', $path, $other);
        $this->assertDone($run);
        $this->assertMessages([], $run);

        $copy = $other->submissions()->sole()->currentPublication;
        $this->assertSame('urn:nbn:de:issue', $other->issues()->sole()->getAttribute('urn'));
        $this->assertSame('urn:nbn:de:article', $copy->getAttribute('urn'));
        $this->assertContains('urn:nbn:de:galley', $copy->galleys->map->getAttribute('urn')->all());

        // The same journal has them already.
        $again = $this->import('native', $path, $other);
        $this->assertDone($again);
        $this->assertContains(
            __('plugins.importexport.native.import.warning.identifierInUse', ['name' => 'URN', 'identifier' => 'urn:nbn:de:article']),
            array_column($again->outcome()->messages(), 'text'),
        );
    }

    public function test_fields_of_plugins_move_along_to_where_the_plugin_is(): void
    {
        [$issue, $submission] = $this->fullIssue();
        [$with, $without, $third] = [$this->newJournal('chemistry'), $this->newJournal('botany'), $this->newJournal('geology')];
        array_map(fn (Journal $journal) => $this->enablePlugin('funding', $journal), [$this->journal, $with, $third]);
        $submission->currentPublication->forceFill(['funder_role' => ['en' => 'None ?>', 'fr_CA' => 'Aucun']])->save();
        $roleIn = fn (Journal $journal) => $journal->submissions()->sole()->currentPublication->getAttribute('funder_role')?->all();

        [$path] = $this->export('native', 'issues', [$issue->id]);
        $this->assertValid($path, self::SCHEMA);

        $this->freeDois();
        $this->assertDone($this->import('native', $path, $with));
        $this->assertSame(['en' => 'None ?>', 'fr_CA' => 'Aucun'], $roleIn($with));

        $this->freeDois();
        $this->assertDone($this->import('native', $path, $without));
        $this->enablePlugin('funding', $without);
        $this->assertSame([], $roleIn($without));

        // Nothing comes in that the form would refuse.
        $this->freeDois();
        $run = $this->import('native', $this->write(str_replace('Aucun', str_repeat('x', 2001), (string) file_get_contents($path))), $third);
        $this->assertDone($run);
        $this->assertSame([], $roleIn($third));
        $this->assertContains(__('plugins.importexport.native.import.warning.invalidValue', ['value' => 'funderRole']), array_column($run->outcome()->messages(), 'text'));
    }

    public function test_numbers_in_the_file_mean_nothing_in_the_journal(): void
    {
        $present = Submission::factory()->for($this->journal)->create();
        $publication = tap($present->publications()->sole())->update(['title' => ['en' => 'Here before'], 'section_id' => $this->section->id]);

        $run = $this->import('native', $this->write($this->article("<publication id=\"$publication->id\" status=\"1\" section_ref=\"RES\"><id type=\"internal\" advice=\"ignore\">$publication->id</id><title>New</title></publication>", "current_publication_id=\"$publication->id\"")));

        $this->assertDone($run);
        $this->assertSame('Here before', $publication->refresh()->title->in('en'));
        $this->assertSame(1, $present->publications()->count());
        $new = $this->journal->submissions()->whereKeyNot($present->id)->sole();
        $this->assertSame('New', $new->currentPublication->title->in('en'));
        $this->assertSame([SubmissionStatus::Queued, WorkflowStage::Submission], [$new->status, $new->stage_id]);
    }

    // Errors

    public function test_all_errors_are_listed_and_nothing_stays(): void
    {
        $version = fn (string $title, string $more = '', string $attributes = 'section_ref="RES"') => "<publication id=\"1\" status=\"1\" $attributes><title>$title</title>$more</publication>";
        $run = $this->import('native', $this->write('<articles xmlns="http://pkp.sfu.ca">'
            .$this->article($version('Good'), root: false)
            .$this->article($version('Elsewhere', attributes: 'section_ref="XYZ"'), root: false)
            .$this->article($version('Nowhere', attributes: ''), root: false)
            .$this->article('<submission_file id="1" file_id="1" stage="submission"><name>a.pdf</name><file id="1" filesize="3" extension="pdf"><embed encoding="base64">%%%</embed></file></submission_file>'.$version('Damaged'), root: false)
            .$this->article($version('Nobody', '<authors><author id="1" seq="1"><givenname/></author></authors>'), root: false)
            .$this->article('', root: false)
            .'</articles>'));

        $this->assertSame('failed', $run->status->value);
        $this->assertMessages([
            __('plugins.importexport.native.import.error.sectionNotFound', ['sectionAbbrev' => 'XYZ', 'title' => 'Elsewhere']),
            __('plugins.importexport.native.error.missingSection', ['title' => 'Nowhere']),
            __('plugins.importexport.native.import.error.contentsUnreadable', ['name' => 'a.pdf']),
            __('plugins.importexport.native.import.warning.fileNotUsed', ['name' => 'a.pdf']),
            __('plugins.importexport.native.import.error.nameMissing', ['line' => 1]),
            __('plugins.importexport.common.error.currentPublicationNullOrMissing'),
        ], $run);
        $this->assertSame(['Article "Elsewhere"', 'Article "Nowhere"', 'Article "Damaged"', 'Article "Damaged"', 'Article "Nobody"', 'Article "Line 1"'], array_column($run->outcome()->messages(), 'place'));
        $this->assertSame([], $run->outcome()->items());
        $this->assertSame([0, 0, 0], [Submission::count(), StoredFile::count(), Issue::count()]);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_files_and_covers_go_away_with_a_failed_import(): void
    {
        [$issue] = $this->fullIssue();
        [$path] = $this->export('native', 'issues', [$issue->id]);
        file_put_contents($path, str_replace('</issues>', '<issue><issue_identification><volume>9</volume></issue_identification><sections><section ref="NEW"><title>Without abbreviation</title></section></sections><articles/></issue></issues>', file_get_contents($path)));
        $other = $this->newJournal('chemistry');

        $run = $this->import('native', $path, $other);
        $this->assertSame('failed', $run->status->value);
        $this->assertSame(__('plugins.importexport.native.import.error.sectionTitleOrAbbrevMissing', ['sectionName' => 'Without abbreviation', 'issueTitle' => 'Vol. 9']), array_last($run->outcome()->messages())['text']);
        $this->assertSame([0, 0, 1], [$other->issues()->count(), $other->submissions()->count(), Submission::count()]);
        $this->assertSame([], Storage::disk('local')->allFiles("journals/$other->id"));
        $this->assertSame([], Storage::disk('public')->allFiles("journals/$other->id"));
        $this->assertNull($other->refresh()->getAttribute('current_issue_id'));
    }

    public function test_issues_that_cannot_be_told_apart(): void
    {
        Issue::factory()->count(2)->for($this->journal)->create(['volume' => 1, 'number' => null, 'year' => 2020, 'show_volume' => true, 'show_year' => true]);
        Issue::factory()->for($this->journal)->create(['volume' => 1, 'number' => '4', 'year' => 2020, 'show_volume' => true, 'show_number' => true, 'show_year' => true]);
        $article = fn (string $identification) => $this->write($this->article("<publication id=\"1\" status=\"1\" section_ref=\"RES\"><title>T</title><issue_identification>$identification</issue_identification></publication>"));

        $run = $this->import('native', $article('<volume>1</volume><year>2020</year>'));
        $this->assertSame('failed', $run->status->value);
        $this->assertMessages([__('plugins.importexport.native.import.error.severalIssues', ['issue' => 'Vol. 1 (2020)'])], $run);

        // Nothing is created by an import that fails, and it does not say so.
        $run = $this->import('native', $this->write('<articles xmlns="http://pkp.sfu.ca">'
            .$this->article('<publication id="1" status="1" section_ref="RES"><title>T</title><issue_identification><volume>9</volume></issue_identification></publication>', root: false)
            .$this->article('', root: false).'</articles>'));
        $this->assertSame('failed', $run->status->value);
        $this->assertMessages([__('plugins.importexport.common.error.currentPublicationNullOrMissing')], $run);
        $this->assertSame(['error' => 1, 'warning' => 0], $run->outcome()->counts());

        $this->assertDone($this->import('native', $article('<volume>1</volume><number>4</number>')));
        $this->assertSame('4', $this->journal->submissions()->sole()->currentPublication->issue->number);
    }

    public function test_elements_that_the_format_does_not_have_are_told(): void
    {
        $run = $this->import('native', $this->write('<issue xmlns="http://pkp.sfu.ca" published="0"><issue_identification><volume>9</volume><colour>red</colour></issue_identification><articles>'
            .$this->article('<publication id="1" status="1" section_ref="RES"><title>T</title><abstrakt><p>A</p></abstrakt><authors><author id="1" seq="1"><givenname>A</givenname><country>CA</country><email>a@example.org</email><shoeSize>9</shoeSize></author></authors></publication>', root: false)
            .'</articles></issue>'));

        $this->assertDone($run);
        $this->assertMessages(array_map(fn (string $name) => __('plugins.importexport.common.error.unknownElement', ['param' => $name]), ['colour', 'abstrakt', 'shoeSize']), $run);
        $this->assertSame(['Issue "Vol. 9"', 'Article "T"', 'Article "T"'], array_column($run->outcome()->messages(), 'place'));
    }

    public function test_values_that_are_not_valid_are_left_out(): void
    {
        $run = $this->import('native', $this->write($this->article('<publication id="1" status="1" section_ref="Research" url_path="a b" date_published="soon">
            <title>T &lt;script&gt;alert(1)&lt;/script&gt;</title><abstract>&lt;p onclick="x"&gt;A&lt;/p&gt;</abstract><licenseUrl>javascript:alert(1)</licenseUrl>
            <authors><author id="1" seq="1" contributor_type="PERSON"><givenname locale="fr_CA">Lise</givenname><familyname locale="fr_CA">Meitner</familyname>
                <country>Austria</country><email>nobody</email><orcid>0000-0002-1825-0097</orcid><contributor_roles><contributor_role_id>999999</contributor_role_id></contributor_roles></author></authors>
        </publication>')));

        $this->assertDone($run);
        $values = array_map(fn (string $value) => __('plugins.importexport.native.import.warning.invalidValue', ['value' => $value]), ['soon', 'a b', 'javascript:alert(1)', 'nobody', 'Austria']);
        $this->assertMessages([...$values, __('plugins.importexport.native.import.warning.unknownContributorRole', ['name' => 'Lise Meitner'])], $run);
        $publication = Publication::sole();
        $this->assertStringNotContainsString('script', $publication->title->in('en'));
        $this->assertSame('<p>A</p>', $publication->abstract->in('en'));
        $author = $publication->contributors->sole();
        $this->assertEquals([['fr_CA' => 'Lise', 'en' => 'Lise'], ['fr_CA' => 'Meitner', 'en' => 'Meitner']], [$author->given_name->all(), $author->family_name->all()]);
        $this->assertSame('https://orcid.org/0000-0002-1825-0097', $author->orcid);
        $this->assertSame(ContributorRoleType::Author, $author->roles->sole()->contributor_role_identifier);
    }

    public function test_what_is_missing_of_a_contributor_is_told(): void
    {
        $run = $this->import('native', $this->write($this->article('<publication id="1" status="1" section_ref="Research"><title>T</title><authors>
            <author id="1" seq="1" contributor_type="PERSON"><givenname locale="en">Kea</givenname><email></email></author>
            <author id="2" seq="2" contributor_type="ORGANIZATION"><givenname locale="en">Kea Trust</givenname><country>NZ</country><orcid>https://orcid.org/0000-0002-1825-0097</orcid></author>
            <author id="3" seq="3" contributor_type="ANONYMOUS"><givenname locale="en">ANONYMOUS</givenname></author>
        </authors></publication>')));

        $this->assertDone($run);
        $this->assertMessages([
            __('plugins.importexport.common.error.missingEmail', ['authorName' => 'Kea']),
            __('plugins.importexport.common.error.missingCountry', ['authorName' => 'Kea']),
        ], $run);
        $contributors = Publication::sole()->contributors;
        $this->assertSame([ContributorType::Person, ContributorType::Organization, ContributorType::Anonymous], $contributors->pluck('contributor_type')->all());
        $this->assertNull($contributors[1]->orcid);
    }

    public function test_a_doi_that_is_none_is_left_out(): void
    {
        $bad = ["10.1234/a\nurl=https://example.org", '10.1234/a b', 'doi:10.1234/a', '10.1234/'.str_repeat('a', 300)];
        $publication = fn (string $doi) => $this->article("<publication id=\"1\" status=\"1\" section_ref=\"Research\"><id type=\"doi\" advice=\"update\">$doi</id><title>T</title></publication>", root: false);
        $run = $this->import('native', $this->write('<articles xmlns="http://pkp.sfu.ca">'.implode('', array_map($publication, [...$bad, '10.1234/(SICI)1097&lt;1::AID&gt;3.0.CO;2-#'])).'</articles>'));
        $this->assertDone($run);
        $this->assertSame(['10.1234/(SICI)1097<1::AID>3.0.CO;2-#'], Doi::query()->pluck('doi')->all());
        $this->assertCount(4, $run->outcome()->messages());
    }

    public function test_numbers_and_days_that_cannot_be_are_left_out(): void
    {
        $run = $this->import('native', $this->write($this->article('<publication id="1" status="1" section_ref="Research" seq="1e999" version_stage="VoR" version_major="99999999999" version_minor="-1" date_published="2024-02-30">
            <title>T</title><authors><author id="1" seq="-1e400" contributor_type="ANONYMOUS"/></authors>
            <article_galley><name locale="en">Data</name><seq>1e400</seq><remote src="https://example.org/'.str_repeat('a', 2100).'"/></article_galley>
        </publication>', 'date_submitted="0000-01-01"')));

        $this->assertDone($run);
        $this->assertCount(5, $run->outcome()->messages());
        $publication = Publication::sole();
        $this->assertSame([1, 0, null], [$publication->version_major, $publication->version_minor, $publication->date_published]);
        $this->assertTrue($publication->submission->date_submitted->isToday());
        $this->assertEquals([0, 1, 0], [$publication->seq, $publication->contributors->sole()->seq, $publication->galleys->sole()->seq]);
        $this->assertNull($publication->galleys->sole()->remote_url);
    }

    public function test_a_draft_was_not_submitted(): void
    {
        $this->assertDone($this->import('native', $this->write(str_replace('submission_progress=""', 'submission_progress="details"', $this->article(
            '<publication id="1" status="1" section_ref="Research"><title>T</title></publication>', 'date_submitted="1970-01-01"',
        )))));
        $this->assertSame(['details', null], [Submission::sole()->submission_progress, Submission::sole()->date_submitted]);
    }

    /** The language of a cover is a part of the name of its file. */
    public function test_a_language_cannot_be_a_path(): void
    {
        $covers = '<covers><cover locale="../../../2/evil"><cover_image>a.png</cover_image><cover_image_alt_text/><embed encoding="base64">'.self::PNG.'</embed></cover></covers>';
        $run = $this->import('native', $this->write($this->article("<publication id=\"1\" status=\"1\" section_ref=\"Research\"><title>T</title>$covers</publication>")));

        $this->assertSame('failed', $run->status->value);
        $this->assertMessages([__('manager.importExport.error.unknownLanguage', ['line' => 1, 'locale' => '../../../2/evil'])], $run);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** 3.6 writes the newest first. */
    public function test_revisions_come_in_as_they_were_made(): void
    {
        $files = implode('', array_map(fn (int $id) => "<file id=\"$id\" extension=\"txt\"><embed encoding=\"base64\">".base64_encode("No. $id").'</embed></file>', [11, 10, 9]));

        foreach ([11 => ['No. 9', 'No. 10', 'No. 11'], 9 => ['No. 10', 'No. 11', 'No. 9']] as $current => $expected) {
            $this->assertDone($this->import('native', $this->write($this->article("<submission_file id=\"1\" file_id=\"$current\" stage=\"submission\"><name>a.txt</name>$files</submission_file><publication id=\"1\" status=\"1\" section_ref=\"Research\"><title>T</title></publication>"))));
            $file = SubmissionFile::query()->orderByDesc('submission_file_id')->firstOrFail();
            $contents = fn (StoredFile $stored) => Storage::disk('local')->get($stored->path);
            $this->assertSame($expected, $file->revisions()->with('file')->reorder('revision_id')->get()->map(fn ($revision) => $contents($revision->file))->all());
            $this->assertSame("No. $current", $contents($file->file));
        }
    }

    public function test_files_that_belong_to_each_other_come_once(): void
    {
        $file = fn (int $id, int $of) => "<submission_file id=\"$id\" file_id=\"$id\" stage=\"dependent\"><name locale=\"en\">$id.txt</name><submission_file_ref id=\"$of\"/><file id=\"$id\" extension=\"txt\"><embed encoding=\"base64\">eA==</embed></file></submission_file>";
        $galley = '<article_galley><name locale="en">Text</name><seq>0</seq><submission_file_ref id="1"/></article_galley>';
        $run = $this->import('native', $this->write($this->article($file(1, 2).$file(2, 1).$file(3, 3)."<publication id=\"1\" status=\"1\" section_ref=\"Research\"><title>T</title>$galley</publication>")));

        $this->assertDone($run);
        $this->assertEquals([FileStage::Galley, FileStage::Dependent], SubmissionFile::query()->orderBy('submission_file_id')->pluck('file_stage')->all());
    }

    // Files elsewhere

    public function test_only_a_command_reads_files_that_are_not_in_the_xml(): void
    {
        $article = fn (string $address) => $this->write($this->article("<submission_file id=\"1\" file_id=\"1\" stage=\"submission\"><name>a.txt</name><file id=\"1\" filesize=\"5\" extension=\"txt\"><href src=\"$address\"/></file></submission_file><publication id=\"1\" status=\"1\" section_ref=\"RES\"><title>T</title></publication>"));
        file_put_contents("$this->directory/beside.txt", 'hello');
        Http::fake(['https://files.example.org/a.txt' => Http::response('world'), 'https://files.example.org/none' => Http::response('', 404)]);

        $run = $this->import('native', $article('beside.txt'));
        $this->assertSame('failed', $run->status->value);
        $this->assertSame(__('plugins.importexport.native.import.error.addressNotAllowed', ['address' => 'beside.txt']), $run->outcome()->messages()[0]['text']);
        Http::assertNothingSent();

        foreach (['beside.txt' => 'hello', 'https://files.example.org/a.txt' => 'world'] as $address => $contents) {
            $this->assertDone($this->import('native', $article($address), inConsole: true));
            $this->assertSame($contents, Storage::disk('local')->get(SubmissionFile::query()->orderByDesc('submission_file_id')->first()->file->path));
        }

        foreach (['../../../../../../../../etc/hosts', '/etc/hosts', 'https://files.example.org/none', 'file:///etc/hosts'] as $address) {
            $run = $this->import('native', $article($address), inConsole: true);
            $this->assertSame('failed', $run->status->value, $address);
            $this->assertSame(__('plugins.importexport.native.import.error.addressUnreadable', ['address' => $address]), $run->outcome()->messages()[0]['text']);
        }
    }

    public function test_an_export_without_the_contents_of_the_files(): void
    {
        [, $submission] = $this->fullIssue();
        [$path] = $this->export('native', 'articles', [$submission->id], ['embed' => false], inConsole: true);
        $this->assertValid($path, self::SCHEMA);
        $file = $submission->files()->where('file_stage', FileStage::Submission)->sole()->file;
        $this->assertStringContainsString("<href src=\"$file->path\" mime_type=\"$file->mimetype\"", file_get_contents($path));
    }

    public function test_what_cannot_be_written_is_reported(): void
    {
        [, $submission] = $this->fullIssue();
        $review = $this->file($submission, FileStage::ReviewFile, 'review.pdf', 'x');
        $lost = $this->file($submission, FileStage::Submission, 'lost.pdf', 'x');
        Storage::disk('local')->delete($lost->file->path);

        [$path, $run] = $this->export('native', 'articles', [$submission->id]);
        $this->assertDone($run);
        $this->assertValid($path, self::SCHEMA);
        $this->assertMessages([
            __('plugins.importexport.native.error.submissionFileSkipped', ['id' => "$review->id (review.pdf)"]),
            __('plugins.importexport.native.error.submissionFileRevisionMissing', ['revision' => $lost->file_id, 'id' => "$lost->id (lost.pdf)", 'path' => $lost->file->path]),
            __('plugins.importexport.native.error.submissionFileWithoutRevision', ['id' => "$lost->id (lost.pdf)"]),
        ], $run);
    }

    public function test_a_manager_who_reviews_anonymously_does_not_get_the_authors(): void
    {
        [$issue, $submission] = $this->fullIssue();
        ReviewAssignment::factory()->for($submission)->for(ReviewRound::factory()->for($submission)->create())
            ->create(['reviewer_id' => $this->manager->id, 'review_method' => ReviewMethod::DoubleAnonymous]);

        foreach (['issues' => $issue->id, 'articles' => $submission->id] as $operation => $id) {
            [$path, $run] = $this->export('native', $operation, [$id]);
            $this->assertDone($run);
            $this->assertMessages([__('plugins.importexport.native.export.warning.reviewedAnonymously')], $run);
            $this->assertStringNotContainsString('<author ', file_get_contents($path));
        }

        [$path, $run] = $this->export('native', 'articles', [$submission->id], as: $this->userWithRole(Role::Manager, $this->journal));
        $this->assertMessages([], $run);
        $this->assertStringContainsString('<author ', file_get_contents($path));
    }

    // Older files

    public function test_a_file_of_3_3(): void
    {
        $this->assertDone($run = $this->import('native', base_path('tests/fixtures/import-export/native-3.3.xml')));
        $this->assertMessages([__('plugins.importexport.common.error.missingCountry', ['authorName' => 'Ada'])], $run);

        $issue = $this->journal->issues()->sole();
        $this->assertSame([12, '1', 2019, true, '2019-04-01'], [$issue->volume, $issue->number, $issue->year, $issue->published, $issue->date_published->format('Y-m-d')]);
        $submission = $this->journal->submissions()->sole();
        $this->assertSame([SubmissionStatus::Published, WorkflowStage::Done, ''], [$submission->status, $submission->stage_id, $submission->submission_progress]);
        [$first, $second] = $submission->publications()->orderBy('publication_id')->with(['termRows', 'contributors.roles', 'contributors.affiliations', 'galleys.submissionFile.file', 'section'])->get()->all();
        $this->assertSame([[1, 0], [2, 0]], [[$first->version_major, $first->version_minor], [$second->version_major, $second->version_minor]]);
        $this->assertSame(VersionStage::VersionOfRecord, $second->version_stage);
        $this->assertSame(['moss', 'fern'], array_map(strval(...), $second->keywords->in('en')));
        $this->assertSame('Moss in winter', $second->title->in('en'));
        $author = $second->contributors->sole();
        $this->assertSame(['en' => 'University of Moss', 'fr_CA' => 'Université de la mousse'], $author->affiliations->sole()->name->all());
        $this->assertSame(ContributorRoleType::Translator, $author->roles->sole()->contributor_role_identifier);
        $this->assertSame('Physics', $second->journal_name->in('en'));
        $this->assertSame('hello', Storage::disk('local')->get($second->galleys->sole()->submissionFile->file->path));
        $this->assertSame('Articles', $second->section->title->in('en'));
    }

    public function test_a_file_of_3_5(): void
    {
        $this->assertDone($run = $this->import('native', base_path('tests/fixtures/import-export/native-3.5.xml')));
        $this->assertMessages([__('plugins.importexport.native.import.warning.issueCreated', ['issue' => 'Vol. 13 (2024)'])], $run);

        $publication = $this->journal->submissions()->sole()->currentPublication;
        $this->assertSame([PublicationStatus::Published, 1, 'Winter Moss', 'The'], [$publication->status, $publication->version_major, $publication->title->in('en'), $publication->prefix->in('en')]);
        $this->assertSame('The Winter Moss', $publication->fullTitle());
        $this->assertSame(['https://ror.org/05ek4tb53', null], $publication->contributors->sole()->affiliations->pluck('ror')->all());
        $this->assertSame(['moss'], array_map(strval(...), $publication->keywords->in('en')));
    }

    // The API

    public function test_it_works_from_the_browser(): void
    {
        [$issue] = $this->fullIssue();
        $this->actingAs($this->manager);
        $tool = collect($this->getJson('/api/v2/journals/physics/tools')->assertOk()->json('data'))->firstWhere('name', 'native');
        $this->assertSame(['import', 'articles', 'issues'], array_column($tool['operations'], 'name'));
        $this->assertSame([], $tool['operations'][1]['options']);

        $this->getJson('/api/v2/journals/physics/tools/native/operations/issues/choices?search=small')->assertJsonPath('data.0.title', 'Vol. 3 No. 2 (2025): The Small Ones')->assertJsonPath('data.0.note', 'Items: 1');
        $run = $this->postJson('/api/v2/journals/physics/tools/native/runs', ['operation' => 'issues', 'ids' => [$issue->id]])->assertStatus(202)->json('data');
        $this->assertSame('done', $run['status']);
        $this->assertStringContainsString('<issues xmlns="http://pkp.sfu.ca"', $this->get($run['result']['url'])->assertOk()->streamedContent());
    }

    // Data

    private function article(string $content, string $attributes = '', bool $root = true): string
    {
        return '<article '.($root ? 'xmlns="http://pkp.sfu.ca" ' : '')."locale=\"en\" stage=\"submission\" status=\"1\" submission_progress=\"\" $attributes>$content</article>";
    }

    /** The journal gives up its DOIs, as when it moves. */
    private function freeDois(): void
    {
        foreach ([Publication::class, Galley::class, Issue::class] as $class) {
            $class::query()->update(['doi_id' => null]);
        }

        Doi::query()->delete();
    }

    private function file(Submission $submission, FileStage $stage, string $name, string $contents, array $attributes = []): SubmissionFile
    {
        return SubmissionFile::factory()->for($submission)->create([
            'file_stage' => $stage, 'name' => ['en' => $name], 'file_id' => $this->stored($submission, $name, $contents)->id,
            'genre_id' => $this->journal->genres()->where('entry_key', 'SUBMISSION')->value('genre_id'), ...$attributes,
        ]);
    }

    private function stored(Submission $submission, string $name, string $contents): StoredFile
    {
        $path = "journals/$submission->context_id/articles/$submission->id/".Str::lower(Str::ulid()).'.'.pathinfo($name, PATHINFO_EXTENSION);
        Storage::disk('local')->put($path, $contents);

        return StoredFile::factory()->create(['path' => $path]);
    }

    private function cover(string $name): string
    {
        Storage::disk('public')->put("journals/{$this->journal->id}/$name", base64_decode(self::PNG));

        return $name;
    }

    private function doi(string $name): int
    {
        return Doi::factory()->create(['context_id' => $this->journal->id, 'doi' => $name, 'status' => DoiStatus::Registered])->id;
    }

    /** @return array{Issue, Submission} */
    private function fullIssue(): array
    {
        $issue = Issue::factory()->for($this->journal)->create([
            'volume' => 3, 'number' => '2', 'year' => 2025, 'show_volume' => true, 'show_number' => true, 'show_year' => true, 'show_title' => true,
            'title' => ['en' => 'The Small Ones'], 'description' => ['en' => '<p>About them</p>'], 'url_path' => 'small-ones', 'published' => true,
            'date_published' => '2025-03-01', 'cover_image' => ['en' => $this->cover('issue.png')], 'cover_image_alt_text' => ['en' => 'A dot'],
            'doi_id' => $this->doi('10.1234/issue'), 'journal_name' => ['en' => 'Physics'], 'journal_primary_locale' => 'en',
        ]);
        $this->journal->update(['current_issue_id' => $issue->id]);
        $issueFile = IssueFile::factory()->for($issue)->create(['file_name' => 'whole.pdf', 'original_file_name' => 'Whole issue.pdf', 'file_size' => 11]);
        Storage::disk('local')->put($issueFile->path(), 'whole issue');
        IssueGalley::factory()->for($issue)->create(['label' => 'PDF', 'locale' => 'en', 'file_id' => $issueFile->id]);

        $submission = Submission::factory()->for($this->journal)->create([
            'locale' => 'en', 'date_submitted' => '2024-05-06', 'status' => SubmissionStatus::Published, 'stage_id' => WorkflowStage::Done, 'submission_progress' => '',
        ]);
        $submission->publications()->getQuery()->delete();
        $draft = Publication::factory()->for($submission)->create(['version_stage' => VersionStage::AuthorOriginal, 'version_major' => 1, 'version_minor' => 0, 'section_id' => $this->section->id]);
        $terms = fn (string $name) => ['en' => [['name' => $name, 'source' => 'LCSH', 'identifier' => "https://example.org/$name"], ['name' => 'plain & simple']]];
        $publication = Publication::factory()->for($submission)->create([
            'section_id' => $this->section->id, 'issue_id' => $issue->id, 'source_publication_id' => $draft->id,
            'version_stage' => VersionStage::VersionOfRecord, 'version_major' => 1, 'version_minor' => 2, 'status' => PublicationStatus::Published,
            'date_published' => '2025-03-01', 'access_status' => PublicationAccess::Open, 'seq' => 4, 'url_path' => 'small', 'pages' => '1-9', 'publisher_id' => 'P-1',
            'title' => ['en' => 'Small <i>things</i> & more', 'fr_CA' => 'Petites choses'], 'prefix' => ['en' => 'The'], 'subtitle' => ['en' => 'A study'],
            'abstract' => ['en' => '<p>Short &amp; clear</p>'], 'plain_language_summary' => ['en' => '<p>Easy</p>'], 'data_availability' => ['en' => '<p>Here</p>'], 'funding_statement' => ['en' => '<p>None</p>'],
            'coverage' => ['en' => 'Europe'], 'rights' => ['en' => 'All'], 'source' => ['en' => 'Lab'], 'type' => ['en' => 'Text'],
            'keywords' => $terms('atoms'), 'subjects' => $terms('physics'), 'disciplines' => $terms('science'), 'supporting_agencies' => $terms('council'),
            'copyright_holder' => ['en' => 'The authors'], 'copyright_year' => 2025, 'license_url' => 'https://creativecommons.org/licenses/by/4.0',
            'cover_image' => ['fr_CA' => ['name' => 'c.png', 'uploadName' => $this->cover('article.png'), 'altText' => 'Un point']],
            'journal_name' => ['en' => 'Physics'], 'journal_abbreviation' => ['en' => 'Phys'], 'journal_primary_locale' => 'en', 'print_issn' => '1234-5679',
            'doi_id' => $this->doi('10.1234/article'),
        ]);
        $submission->update(['current_publication_id' => $publication->id]);

        RorOrganization::factory()->create(['ror' => 'https://ror.org/05ek4tb53', 'name' => ['en' => 'University of Vienna']]);
        $person = Contributor::factory()->for($publication)->create([
            'seq' => 1, 'given_name' => ['en' => 'Lise', 'fr_CA' => 'Élise'], 'family_name' => ['en' => 'Meitner'], 'email' => 'lise@example.org', 'country' => 'AT', 'orcid' => 'https://orcid.org/0000-0002-1825-0097', 'is_orcid_verified' => true,
        ]);
        $person->roles()->attach($this->journal->contributorRoles()->where('contributor_role_identifier', ContributorRoleType::Translator)->sole());
        $person->affiliations()->create(['ror' => 'https://ror.org/05ek4tb53']);
        $person->affiliations()->create(['name' => ['en' => 'Home']]);
        $organisation = Contributor::factory()->for($publication)->create(['seq' => 2, 'contributor_type' => ContributorType::Organization, 'organization_name' => ['en' => 'The Institute'], 'given_name' => [], 'family_name' => [], 'include_in_browse' => false, 'country' => 'DE', 'email' => null]);
        $anonymous = Contributor::factory()->for($publication)->create(['seq' => 3, 'contributor_type' => ContributorType::Anonymous, 'given_name' => [], 'family_name' => [], 'email' => null]);
        $publication->update(['primary_contact_id' => $person->id]);
        $publication->citations()->create(['raw_citation' => 'First <i>one</i>. https://doi.org/10.5555/abc', 'seq' => 1]);
        $publication->citations()->create(['raw_citation' => 'Second', 'seq' => 2]);

        $manuscript = $this->file($submission, FileStage::Submission, 'manuscript.docx', 'words');
        $this->file($submission, FileStage::ProductionReady, 'manuscript.docx', '', ['file_id' => $manuscript->file_id, 'source_submission_file_id' => $manuscript->id]);
        $galley = Galley::factory()->for($publication)->create(['label' => 'HTML', 'locale' => 'en', 'is_approved' => true, 'url_path' => 'html', 'seq' => 1, 'doi_id' => $this->doi('10.1234/galley'), 'submission_file_id' => null]);
        $html = $this->file($submission, FileStage::Galley, 'full.html', 'old', ['assoc_type' => $galley->getMorphClass(), 'assoc_id' => $galley->id]);
        $html->update(['file_id' => $this->stored($submission, 'full.html', 'new')->id]);
        $galley->update(['submission_file_id' => $html->id]);
        $this->file($submission, FileStage::Dependent, 'dot.png', base64_decode(self::PNG), ['assoc_type' => $html->getMorphClass(), 'assoc_id' => $html->id, 'credit' => 'By me']);
        Galley::factory()->for($publication)->create(['label' => 'Video', 'locale' => 'en', 'seq' => 2, 'remote_url' => 'https://example.org/video', 'submission_file_id' => null]);

        return [$issue, $submission];
    }
}
