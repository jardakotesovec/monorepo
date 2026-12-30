<?php

namespace Tests\Feature\Publications;

use App\Enums\IssueAssignment;
use App\Enums\PublicationAccess;
use App\Models\Issue;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Pkp\Core\Actions\Files\AddSubmissionFile;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Events\PublicationChanged;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Jobs\ResetRights;
use Pkp\Core\Mail\Submissions\PublicationPublished;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\CreditRole;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Galleys\Galley;

final class PublicationApiTest extends PublicationTestCase
{
    public function test_it_shows_a_version_with_what_a_form_needs(): void
    {
        $this->actAs($this->manager);
        $this->journal->update(['license_url' => 'https://creativecommons.org/licenses/by/4.0', 'keywords' => MetadataRequirement::Required]);
        $this->section->update(['abstract_word_count' => 100]);
        $submission = $this->submission(['keywords' => ['en' => [['name' => 'whales']]]]);

        $this->getJson($this->toPublication($submission->currentPublication))->assertOk()
            ->assertJsonPath('data.status', 'queued')
            ->assertJsonPath('data.versionStage', null)
            ->assertJsonPath('data.keywords.en.0.name', 'whales')
            ->assertJsonPath('data.languages', ['en', 'fr_CA'])
            ->assertJsonPath('data.requirements.abstract', true)
            ->assertJsonPath('data.requirements.wordLimit', 100)
            ->assertJsonPath('data.requirements.metadata.keywords', 'required')
            ->assertJsonPath('data.defaultRights.licenseUrl', 'https://creativecommons.org/licenses/by/4.0')
            ->assertJsonPath('data.defaultRights.copyrightYearBasis', 'issue')
            ->assertJsonPath('data.requirements.galleyPublisherId', false)
            ->assertJsonPath('data.can.manage', true)
            ->assertJsonPath('data.url', null);
    }

    public function test_listeners_can_ask_which_field_was_changed(): void
    {
        $changed = [];
        Event::listen(function (PublicationChanged $event) use (&$changed) {
            $changed = [$event->publication->wasChanged('title'), $event->publication->wasChanged('abstract')];
        });

        $this->actAs($this->manager);
        $this->patchJson($this->toPublication($this->submission()->currentPublication), ['title' => ['en' => 'Moss']])->assertOk();

        $this->assertSame([true, false], $changed);
    }

    public function test_editors_change_metadata_and_place(): void
    {
        Event::fake([PublicationChanged::class]);
        $this->actAs($this->manager);
        $submission = $this->submission();
        $issue = Issue::factory()->for($this->journal)->create(['published' => false]);
        $category = Category::factory()->for($this->journal)->create();
        $round = ReviewRound::factory()->for($submission)->create();

        $this->patchJson($this->toPublication($submission->currentPublication), [
            'title' => ['fr_CA' => 'Baleines'],
            'issueId' => $issue->id,
            'issueAssignment' => 'withIssue',
            'categoryIds' => [$category->id],
            'reviewRoundIds' => [$round->id],
            'publicationDate' => '2026-02-01',
            'urlPath' => 'whales',
            'access' => 'open',
            'updateType' => 'correction',
            'pages' => '1-8',
        ])->assertOk()
            ->assertJsonPath('data.title.fr_CA', 'Baleines')
            ->assertJsonPath('data.issueAssignment', 'withIssue')
            ->assertJsonPath('data.categoryIds', [$category->id])
            ->assertJsonPath('data.reviewRoundIds', [$round->id])
            ->assertJsonPath('data.publicationDate', '2026-02-01')
            ->assertJsonPath('data.access', 'open')
            ->assertJsonPath('data.updateType', 'correction');
        $this->assertNotEmpty($submission->fresh()->currentPublication->title->in('en'));
        Event::assertDispatchedTimes(PublicationChanged::class, 1);

        $this->patchJson($this->toPublication($submission->currentPublication), ['pages' => '1-8'])->assertOk();
        Event::assertDispatchedTimes(PublicationChanged::class, 1);
        $this->assertSame(1, EventLogEntry::query()->where('event_type', SubmissionLogEvent::MetadataUpdated)->count());
    }

    public function test_an_article_is_open_although_the_journal_sells_subscriptions(): void
    {
        $address = $this->toPublication(($submission = $this->submission())->currentPublication);
        $this->actAs($this->manager);
        $this->getJson($address)->assertOk()->assertJsonPath('data.requirements.access', false);
        $this->journal->update(['publishing_mode' => PublishingMode::Subscription]);
        $this->getJson($address)->assertOk()->assertJsonPath('data.requirements.access', true)->assertJsonPath('data.access', 'asIssue');
        $this->patchJson($address, ['access' => 'open'])->assertOk()->assertJsonPath('data.access', 'open');

        // Not even an author who may change the metadata.
        $this->assign($author = User::factory()->create(), $submission, Role::Author, ['can_change_metadata' => true]);
        $this->actAs($author);
        $this->patchJson($address, ['access' => 'asIssue']);
        $this->assertSame(PublicationAccess::Open, $submission->currentPublication->refresh()->access_status);
    }

    public function test_invalid_metadata(): void
    {
        $this->actAs($this->manager);
        $publication = $this->submission()->currentPublication;
        $this->section->update(['abstract_word_count' => 3]);
        $this->submission(['url_path' => 'taken']);
        $elsewhere = Submission::factory()->create();
        $future = Issue::factory()->for($this->journal)->create(['published' => false]);

        foreach ([
            'title.en' => ['title' => ['en' => null]],
            'title' => ['title' => ['de' => 'Wale']],
            'abstract.en' => ['abstract' => ['en' => '<p>One two three four</p>']],
            'urlPath' => ['urlPath' => 'taken'],
            'sectionId' => ['sectionId' => Section::factory()->create()->id],
            'issueId' => ['issueId' => Issue::factory()->create()->id],
            'categoryIds.0' => ['categoryIds' => [Category::factory()->create()->id]],
            'reviewRoundIds.0' => ['reviewRoundIds' => [ReviewRound::factory()->for($elsewhere)->create()->id]],
            'primaryContactId' => ['primaryContactId' => $this->contributor($elsewhere->currentPublication)->id],
            'status' => ['status' => 'published'],
            'updateType' => ['updateType' => 'miracle'],
        ] as $property => $input) {
            $this->patchJson($this->toPublication($publication), $input)->assertUnprocessable()->assertJsonValidationErrors($property);
        }

        $this->patchJson($this->toPublication($publication), ['issueAssignment' => 'withIssue'])->assertJsonValidationErrors('issueId');
        $this->patchJson($this->toPublication($publication), ['issueAssignment' => 'publishedIssue', 'issueId' => $future->id])->assertJsonValidationErrors('issueId');

        // What was missing before does not keep anybody from changing something else.
        $publication->update(['title' => []]);
        $this->patchJson($this->toPublication($publication), ['pages' => '3'])->assertOk();
    }

    public function test_a_required_plain_language_summary_cannot_be_emptied(): void
    {
        $this->actAs($this->manager);
        $this->journal->update(['plain_language_summary' => MetadataRequirement::Required, 'keywords' => MetadataRequirement::Required]);
        $url = $this->toPublication($this->submission()->currentPublication);

        $this->patchJson($url, ['keywords' => ['en' => []], 'licenseUrl' => null])->assertOk();
        $this->patchJson($url, ['title' => ['en' => 'Whales'], 'plainLanguageSummary' => ['en' => '']])->assertJsonValidationErrors('plainLanguageSummary.en');
        $this->patchJson($url, ['plainLanguageSummary' => ['en' => '<p>For every reader.</p>']])->assertOk();
        $this->patchJson($url, ['plainLanguageSummary' => null])->assertJsonValidationErrors('plainLanguageSummary.en');
    }

    public function test_texts_in_a_language_that_the_journal_stopped_using_can_be_changed(): void
    {
        $this->actAs($this->manager);
        $url = $this->toPublication($this->submission(['coverage' => ['de' => 'Nordsee']])->currentPublication);

        $this->getJson($url)->assertJsonPath('data.languages', ['en', 'fr_CA', 'de']);
        $this->patchJson($url, ['coverage' => ['de' => 'Ostsee']])->assertOk();
    }

    public function test_authors_change_the_texts_only_and_only_if_they_may(): void
    {
        $submission = $this->submission();
        $publication = $submission->currentPublication;

        $this->actAs($this->author($submission));
        $this->getJson($this->toPublication($publication))->assertOk()
            ->assertJsonPath('data.can.update', true)->assertJsonPath('data.can.manage', false)->assertJsonPath('data.can.publish', false);
        $this->patchJson($this->toPublication($publication), ['title' => ['en' => 'New']])->assertOk();
        $this->patchJson($this->toPublication($publication), ['pages' => '1', 'issueId' => null, 'urlPath' => 'mine', 'categoryIds' => []])
            ->assertJsonValidationErrors(['pages', 'issueId', 'urlPath', 'categoryIds']);

        $this->actAs($this->author($submission, canEdit: false));
        $this->patchJson($this->toPublication($publication), ['title' => ['en' => 'New']])->assertForbidden();

        $publication->update(['status' => PublicationStatus::Published]);
        $this->actAs($this->author($submission));
        $this->patchJson($this->toPublication($publication), ['title' => ['en' => 'New']])->assertForbidden();
        $this->actAs($this->manager);
        $this->patchJson($this->toPublication($publication), ['title' => ['en' => 'New']])->assertOk();
    }

    public function test_authors_choose_categories_of_a_draft_if_the_journal_wants_it(): void
    {
        $submission = $this->draft($this->actAs(User::factory()->create()));
        $category = Category::factory()->for($this->journal)->create();

        $this->patchJson($this->toPublication($submission->currentPublication), ['categoryIds' => [$category->id]])->assertJsonValidationErrors('categoryIds.0');
        $this->journal->update(['submit_with_categories' => true]);
        $this->patchJson($this->toPublication($submission->currentPublication), ['categoryIds' => [$category->id], 'title' => ['en' => null]])->assertOk()
            ->assertJsonPath('data.categoryIds', [$category->id]);
    }

    public function test_covers_are_shared_by_versions_until_one_is_replaced(): void
    {
        $this->actAs($this->manager);
        $publication = $this->submission()->currentPublication;
        $upload = fn () => $this->postJson("$this->url/uploads", ['file' => UploadedFile::fake()->image('cover.png', 20, 10)])->json('data.id');

        $twice = $upload();
        $this->patchJson($this->toPublication($publication), ['updateType' => null, 'coverImage' => ['en' => ['uploadId' => $twice], 'fr_CA' => ['uploadId' => $twice]]])
            ->assertJsonValidationErrors(['updateType', 'coverImage.fr_CA.uploadId']);

        $first = $this->patchJson($this->toPublication($publication), ['coverImage' => ['en' => ['uploadId' => $upload(), 'altText' => 'A whale']]])->assertOk()
            ->assertJsonPath('data.coverImage.en.altText', 'A whale');
        $this->assertCount(1, Storage::disk('public')->allFiles());

        $versionId = $this->postJson($this->toPublication($publication, 'versions'), ['versionStage' => 'versionOfRecord'])->assertCreated()
            ->assertJsonPath('data.coverImage.en.url', $first->json('data.coverImage.en.url'))
            ->json('data.id');
        $version = Publication::find($versionId);

        $this->patchJson($this->toPublication($version), ['coverImage' => ['en' => ['uploadId' => $upload()]]])->assertOk();
        $this->assertCount(2, Storage::disk('public')->allFiles());
        $this->patchJson($this->toPublication($version), ['coverImage' => null])->assertOk()->assertJsonPath('data.coverImage', []);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_a_correction_does_not_move_an_article_in_the_feeds(): void
    {
        $this->actAs($this->manager);
        $submission = $this->submission(['date_published' => '2025-01-01', 'status' => PublicationStatus::Published, 'last_modified' => '2025-01-01', ...$this->numbered()]);
        $submission->update(['last_modified' => '2025-01-01 10:00:00']);
        $published = $submission->currentPublication;

        $this->patchJson($this->toPublication($published), ['title' => ['en' => 'Corrected']])->assertOk();
        $this->postJson($this->toPublication($published, 'versions'), ['versionStage' => 'versionOfRecord', 'isMinor' => true])->assertCreated();

        $this->assertTrue($published->fresh()->last_modified->isToday());
        $this->assertSame('2025-01-01 10:00:00', $submission->fresh()->last_modified->toDateTimeString());
    }

    public function test_a_new_version_is_a_complete_copy(): void
    {
        $this->actAs($this->manager);
        $submission = $this->submission(['keywords' => ['en' => [['name' => 'whales']]], 'date_published' => '2025-01-01', ...$this->numbered()]);
        $source = $submission->currentPublication;
        $source->update(['status' => PublicationStatus::Published, 'doi_id' => Doi::factory()->for($this->journal)->create()->id]);
        $second = $this->contributor($source);
        $person = $this->contributor($source);
        $person->creditRoles()->attach(CreditRole::query()->first(), ['credit_degree' => 'LEAD']);
        $person->roles()->attach($this->journal->contributorRoles()->first());
        Affiliation::factory()->create(['author_id' => $person->id]);
        $source->update(['primary_contact_id' => $person->id]);
        Citation::factory()->for($source)->create(['title' => 'Known']);
        DataCitation::factory()->for($source)->create();
        $source->categories()->attach(Category::factory()->for($this->journal)->create());
        $galley = Galley::factory()->for($source)->create();
        Genre::factory()->for($this->journal)->create();

        $response = $this->postJson($this->toPublication($source, 'versions'), ['versionStage' => 'versionOfRecord', 'isMinor' => true])
            ->assertCreated()
            ->assertJsonPath('data.versionMajor', 1)
            ->assertJsonPath('data.versionMinor', 1)
            ->assertJsonPath('data.status', 'queued')
            ->assertJsonPath('data.publicationDate', null)
            ->assertJsonPath('data.sourcePublicationId', $source->id)
            ->assertJsonPath('data.keywords.en.0.name', 'whales');

        $version = Publication::find($response->json('data.id'));
        $copy = $version->contributors()->reorder()->latest('seq')->first();
        $this->assertCount(2, $version->contributors()->get());
        $this->assertNotSame($person->id, $copy->id);
        $this->assertSame($copy->id, $version->primary_contact_id);
        $this->assertCount(1, $copy->affiliations);
        $this->assertCount(1, $copy->roles);
        $this->assertSame('LEAD', $copy->creditRoles->first()->credit->credit_degree->value);
        $this->assertSame('Known', $version->citations()->first()->title);
        $this->assertCount(1, $version->dataCitations()->get());
        $this->assertCount(1, $version->categories()->get());
        $this->assertSame($source->doi_id, $version->doi_id);
        $this->assertSame($source->id, $submission->fresh()->current_publication_id, 'Readers still see the published version.');

        $copiedGalley = $version->galleys()->first();
        $this->assertNotSame($galley->submission_file_id, $copiedGalley->submission_file_id);
        $this->assertSame($galley->submissionFile->file_id, $copiedGalley->submissionFile->file_id);
        $this->assertSame($copiedGalley->id, $copiedGalley->submissionFile->assoc_id);
        $this->assertNotNull($second->fresh());
    }

    public function test_details_and_number_are_saved_in_one_step(): void
    {
        $this->actAs($this->manager);
        $publication = $this->submission($this->numbered())->currentPublication;
        $lines = fn () => EventLogEntry::query()->where('event_type', SubmissionLogEvent::MetadataUpdated)->count();

        $this->patchJson($this->toPublication($publication), ['issueAssignment' => 'noIssue', 'version' => ['versionStage' => 'authorOriginal']])->assertOk()
            ->assertJsonPath('data.versionStage', 'authorOriginal')->assertJsonPath('data.versionMajor', 1);
        $this->assertSame(1, $lines());

        // All of it or nothing.
        $this->patchJson($this->toPublication($publication), ['pages' => '7', 'version' => ['versionStage' => 'final']])->assertJsonValidationErrors('version.versionStage');
        $publication->update(['status' => PublicationStatus::Published]);
        $this->patchJson($this->toPublication($publication), ['pages' => '7', 'version' => ['versionStage' => 'versionOfRecord']])->assertConflict()->assertJsonPath('code', 'unpublish_first');
        $this->assertNull($publication->refresh()->pages);
        $this->assertSame(1, $lines());
    }

    public function test_versions_are_numbered(): void
    {
        $this->actAs($this->manager);
        $submission = $this->submission();
        $publication = $submission->currentPublication;

        $this->putJson($this->toPublication($publication, 'version'), ['versionStage' => 'authorOriginal'])->assertOk()
            ->assertJsonPath('data.versionStage', 'authorOriginal')->assertJsonPath('data.versionMajor', 1);
        $this->putJson($this->toPublication($publication, 'version'), ['versionStage' => 'final'])->assertJsonValidationErrors('versionStage');
        $this->getJson($this->to($submission, 'nextVersions'))->assertOk()
            ->assertJsonPath('data.0.versionMajor', 2)
            ->assertJsonPath('data.1.versionMinor', 1)
            ->assertJsonCount(4, 'data');

        $publication->update(['status' => PublicationStatus::Published]);
        $this->putJson($this->toPublication($publication, 'version'), ['versionStage' => 'versionOfRecord'])->assertConflict();
    }

    public function test_a_new_version_takes_over_what_is_not_said(): void
    {
        $this->actAs($this->manager);
        $submission = $this->submission($this->numbered());
        $url = $this->toPublication($submission->currentPublication, 'versions');
        $round = ReviewRound::factory()->for($submission)->create();

        $id = $this->postJson($url)->assertCreated()
            ->assertJsonPath('data.versionStage', Str::camel($submission->currentPublication->version_stage->name))
            ->assertJsonPath('data.versionMinor', 1)
            ->assertJsonPath('data.reviewRoundIds', [$round->id])->json('data.id');

        // With two rounds it is not clear which one led to it.
        ReviewRound::factory()->for($submission)->create(['round' => 2]);
        ReviewRound::factory()->for($submission)->create(['round' => 3]);
        $this->postJson($url)->assertCreated()->assertJsonPath('data.reviewRoundIds', []);
        $this->assertSame($id, $round->fresh()->publication_id);
    }

    public function test_a_major_version_can_get_a_doi_of_its_own(): void
    {
        $this->actAs($this->manager);
        $this->journal->update(['doi_versioning' => true]);
        $submission = $this->submission($this->numbered());
        $doi = Doi::factory()->for($this->journal)->create();
        $submission->currentPublication->update(['doi_id' => $doi->id]);
        $url = $this->toPublication($submission->currentPublication, 'versions');

        $this->postJson($url, ['isMinor' => true])->assertJsonPath('data.doi', $doi->doi);
        $this->assertNotSame($doi->doi, $this->postJson($url, ['isMinor' => false])->assertCreated()->json('data.doi'));
    }

    public function test_a_version_is_deleted_unless_it_is_the_only_one_or_online(): void
    {
        $this->actAs($this->manager);
        $submission = $this->submission($this->numbered());
        $publication = $submission->currentPublication;
        $this->deleteJson($this->toPublication($publication))->assertConflict()->assertJsonPath('code', 'last_version');

        $version = Publication::find($this->postJson($this->toPublication($publication, 'versions'), ['versionStage' => 'versionOfRecord'])->json('data.id'));
        Galley::factory()->for($version)->create();
        ReviewRound::factory()->for($submission)->create(['publication_id' => $version->id]);
        $this->assertSame($version->id, $submission->fresh()->current_publication_id);

        $this->deleteJson($this->toPublication($version))->assertNoContent();
        $this->assertSame($publication->id, $submission->fresh()->current_publication_id);
        $this->assertDatabaseCount('review_rounds', 1);

        $publication->update(['status' => PublicationStatus::Published]);
        $this->deleteJson($this->toPublication($publication))->assertConflict()->assertJsonPath('code', 'unpublish_first');
    }

    public function test_it_says_whether_a_version_can_be_published(): void
    {
        $this->actAs($this->manager);
        $this->journal->update(['plain_language_summary' => MetadataRequirement::Required]);
        $issue = Issue::factory()->for($this->journal)->create(['published' => false]);
        $publication = $this->submission([...$this->numbered(VersionStage::UnderReview), 'issue_id' => $issue->id, 'issue_assignment' => IssueAssignment::WithIssue])->currentPublication;

        $response = $this->getJson($this->toPublication($publication, 'publishing'))->assertOk()
            ->assertJsonPath('data.can.publish', false)
            ->assertJsonPath('data.outcome', 'scheduled')
            ->assertJsonPath('data.needsDetails', false)
            ->assertJsonPath('data.issueAssignments.*.value', ['noIssue', 'beforeIssue', 'withIssue']);
        $this->assertSame(['plainLanguageSummary', 'reviewRoundIds'], array_column($response->json('data.problems'), 'property'));
        $this->assertSame('Plain Language Summary: This field is required.', $response->json('data.problems.0.message'));
        $this->postJson($this->toPublication($publication, 'publish'))->assertJsonValidationErrors(['plainLanguageSummary.en', 'reviewRoundIds']);

        $publication->update(['plain_language_summary' => ['en' => '<p>Whales are large.</p>']]);
        ReviewRound::factory()->for($publication->submission)->create(['publication_id' => $publication->id]);

        $this->getJson($this->toPublication($publication, 'publishing'))->assertJsonPath('data.can.publish', true);
        $this->postJson($this->toPublication($publication, 'publish'))->assertOk()->assertJsonPath('data.status', 'scheduled');
        $this->postJson($this->toPublication($publication, 'publish'))->assertConflict()->assertJsonPath('code', 'already_scheduled');
        $this->patchJson($this->toPublication($publication), ['issueId' => null])->assertConflict()->assertJsonPath('code', 'unpublish_first');
        $this->postJson($this->toPublication($publication, 'unpublish'))->assertOk()->assertJsonPath('data.status', 'queued');
    }

    public function test_publishing_tells_the_authors(): void
    {
        $this->journal->update(['contact_email' => 'journal@example.org', 'contact_name' => 'Ada']);
        $submission = $this->submission();
        $author = $this->author($submission);
        $this->actAs($this->manager);

        $url = $this->postJson($this->toPublication($submission->currentPublication, 'publish'))->assertOk()
            ->assertJsonPath('data.status', 'published')->json('data.url');

        $this->assertStringContainsString("/article/view/$submission->id", $url);
        Mail::assertQueued(PublicationPublished::class, fn ($mail) => $mail->hasTo($author->email)
            && $mail->build() === null && $mail->hasFrom('journal@example.org', (string) $this->journal->name));
        $this->assertSame(1, $author->notifications()->count());

        $this->postJson($this->toPublication($submission->currentPublication, 'unpublish'))->assertOk();
        $this->assertSame(0, $author->notifications()->count());
    }

    public function test_only_who_publishes_can_do_that(): void
    {
        $submission = $this->submission();
        $publication = $submission->currentPublication;
        $editor = User::factory()->create();
        $this->assign($editor, $submission, Role::SectionEditor, ['can_change_metadata' => true, 'recommend_only' => true]);
        $assistant = User::factory()->create();
        $this->assign($assistant, $submission, Role::Assistant, ['can_change_metadata' => true]);
        $wroteIt = $this->author($submission);
        $this->assign($wroteIt, $submission, Role::SectionEditor, ['can_change_metadata' => true]);

        foreach ([$editor, $assistant, $wroteIt, $this->author($submission)] as $user) {
            $this->actAs($user);
            $this->getJson($this->toPublication($publication, 'publishing'))->assertForbidden();
            $this->postJson($this->toPublication($publication, 'publish'))->assertForbidden();
            $this->postJson($this->toPublication($publication, 'unpublish'))->assertForbidden();
            $this->postJson($this->toPublication($publication, 'versions'), [])->assertForbidden();
            $this->putJson($this->toPublication($publication, 'version'), [])->assertForbidden();
            $this->deleteJson($this->toPublication($publication))->assertForbidden();
        }
    }

    public function test_the_editor_of_a_section_publishes_what_somebody_prepared(): void
    {
        Issue::factory()->for($this->journal)->create();
        $submission = $this->submission();
        $publication = $submission->currentPublication;
        // As a guest editor, who does not change metadata.
        $editor = User::factory()->create();
        $this->assign($editor, $submission, Role::SectionEditor, ['can_change_metadata' => false]);

        $this->actAs($editor);
        $this->putJson($this->toPublication($publication, 'version'), ['versionStage' => 'versionOfRecord'])->assertForbidden();
        $this->getJson($this->toPublication($publication, 'publishing'))->assertOk()
            ->assertJsonPath('data.can.publish', false)
            ->assertJsonPath('data.problems.*.property', ['versionStage', 'issueAssignment']);
        $this->postJson($this->toPublication($publication, 'publish'))->assertJsonValidationErrors(['versionStage', 'issueAssignment']);

        $publication->update([...$this->numbered(), 'issue_assignment' => IssueAssignment::NoIssue]);

        $this->postJson($this->toPublication($publication, 'publish'))->assertOk()->assertJsonPath('data.status', 'published');
        $this->getJson($this->to($submission))->assertJsonPath('data.can.createVersion', true);
        $this->postJson($this->toPublication($publication, 'versions'))->assertCreated();
        $this->postJson($this->toPublication($publication, 'unpublish'))->assertOk()->assertJsonPath('data.status', 'queued');
    }

    public function test_the_details_are_looked_at_again(): void
    {
        $this->actAs($this->manager);
        $issue = Issue::factory()->for($this->journal)->published()->create();
        $submission = $this->submission($this->numbered());
        $publication = $submission->currentPublication;
        $needsDetails = fn (int $id) => $this->getJson($this->to($submission, "publications/$id/publishing"))->assertOk()->json('data.needsDetails');
        $choose = fn (int $id) => $this->patchJson($this->to($submission, "publications/$id"), ['issueAssignment' => 'publishedIssue', 'issueId' => $issue->id])->assertOk();

        $this->assertTrue($needsDetails($publication->id));
        $choose($publication->id);
        $this->assertFalse($needsDetails($publication->id));

        $this->postJson($this->toPublication($publication, 'publish'))->assertOk();
        $version = $this->postJson($this->toPublication($publication, 'versions'))->assertCreated()
            ->assertJsonPath('data.issueAssignment', 'publishedIssue')->assertJsonPath('data.issueId', $issue->id)->json('data.id');
        $this->assertTrue($needsDetails($version));
        $choose($version);
        $this->assertFalse($needsDetails($version));

        $this->postJson($this->toPublication($publication, 'unpublish'))->assertOk();
        $this->assertTrue($needsDetails($publication->id));

        $deleted = $issue->id + 1000;
        $this->patchJson($this->toPublication($publication), ['issueId' => $deleted])->assertJsonValidationErrors(['issueId' => __('publication.invalidIssue')]);
    }

    public function test_the_details_are_looked_at_once_in_a_journal_without_issues(): void
    {
        $this->actAs($this->manager);
        $submission = $this->submission($this->numbered());
        $publication = $submission->currentPublication;
        $needsDetails = fn (int $id) => $this->getJson($this->to($submission, "publications/$id/publishing"))->assertOk()->json('data.needsDetails');
        $confirm = fn (int $id) => $this->patchJson($this->to($submission, "publications/$id"), ['issueAssignment' => 'noIssue', 'issueId' => null])->assertOk();

        $this->assertTrue($needsDetails($publication->id));
        $confirm($publication->id);
        $this->assertFalse($needsDetails($publication->id));

        $this->postJson($this->toPublication($publication, 'publish'))->assertOk();
        $version = $this->postJson($this->toPublication($publication, 'versions'))->assertCreated()->json('data.id');
        $this->assertTrue($needsDetails($version));
        $confirm($version);
        $this->assertFalse($needsDetails($version));
    }

    public function test_versions_of_one_day_have_different_names(): void
    {
        $this->actAs($this->manager);
        $submission = $this->submission();
        $this->postJson($this->toPublication($submission->currentPublication, 'versions'))->assertCreated();

        [$first, $second] = $this->getJson($this->to($submission))->assertOk()->json('data.publications.*.versionName');
        $this->assertSame("$first #2", $second);
    }

    public function test_orcids_warn_and_do_not_prevent(): void
    {
        $this->actAs($this->manager);
        $this->journal->update(['orcid_enabled' => true]);
        $publication = $this->submission($this->numbered())->currentPublication;
        $orcid = 'https://orcid.org/0000-0002-1825-0097';
        $people = [$this->contributor($publication, ['orcid' => $orcid]), $this->contributor($publication, ['orcid' => $orcid])];
        $warnings = fn () => $this->getJson($this->toPublication($publication, 'publishing'))->assertJsonPath('data.can.publish', true)->json('data.warnings.*.message');

        $this->assertSame([__('orcid.verify.hasUnauthenticatedOrcid')], $warnings());

        foreach ($people as $person) {
            $person->update(['is_orcid_verified' => true]);
        }
        $this->assertSame([__('orcid.verify.duplicateOrcidAuthor')], $warnings());
    }

    public function test_rights_are_reset_in_the_background(): void
    {
        $license = 'https://creativecommons.org/licenses/by/4.0';
        $queued = $this->submission(['copyright_year' => 1970, 'license_url' => 'https://example.org/old']);
        $published = $this->submission(['date_published' => '2024-05-01', 'status' => PublicationStatus::Published, 'copyright_holder' => ['en' => 'Somebody']]);
        $untouched = $this->submission();
        $this->journal->update(['license_url' => $license]);

        $this->actAs($this->userWithRole(Role::SectionEditor, $this->journal));
        $this->postJson("$this->url/rights/reset")->assertForbidden();
        Queue::fake();
        $this->actAs($this->manager);
        $this->postJson("$this->url/rights/reset")->assertStatus(202);
        Queue::assertPushed(ResetRights::class);

        Event::fake([PublicationChanged::class]);
        app()->call([new ResetRights($this->journal->fresh(), $this->manager), 'handle']);
        $rights = fn (Submission $submission) => $submission->fresh()->currentPublication->only(['copyright_year', 'license_url']);
        $this->assertSame(['copyright_year' => 2024, 'license_url' => $license], $rights($published));
        $this->assertSame((string) $this->journal->name, (string) $published->fresh()->currentPublication->copyright_holder);
        // They get theirs when they are published.
        $this->assertSame(['copyright_year' => null, 'license_url' => null], $rights($queued));
        $this->assertEqualsCanonicalizing([$queued->id, $published->id], EventLogEntry::query()
            ->where('event_type', SubmissionLogEvent::MetadataUpdated)->where('user_id', $this->manager->id)->pluck('assoc_id')->all());
        Event::assertDispatchedTimes(PublicationChanged::class, 2);
    }

    public function test_media_files_go_along_with_a_new_version(): void
    {
        $this->actAs($this->manager);
        $submission = $this->submission();
        $id = $this->postJson("$this->url/uploads", ['file' => UploadedFile::fake()->create('a.png', 5)])->json('data.id');
        app(AddSubmissionFile::class)->handle($submission, app(Uploads::class)->find($id, $this->manager), FileStage::Media, $this->manager, owner: $submission->currentPublication);

        $version = $this->postJson($this->toPublication($submission->currentPublication, 'versions'))->assertCreated()->json('data.id');

        $this->assertSame(1, Publication::find($version)->files()->count());
        $this->assertSame(1, $submission->currentPublication->files()->count());
    }
}
