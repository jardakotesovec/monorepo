<?php

namespace Tests\Feature\Publications;

use App\Models\Issue;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\SubmissionSubmitted;
use Pkp\Core\Mail\Submissions\EditorAssigned;
use Pkp\Core\Mail\Submissions\SubmissionAcknowledgement;
use Pkp\Core\Mail\Submissions\SubmissionAcknowledgementToOtherAuthors;
use Pkp\Core\Mail\Submissions\SubmissionNeedsEditor;
use Pkp\Core\Mail\Submissions\SubmissionSavedForLater;
use Pkp\Core\Mail\Submissions\TaskNotice;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\EmailLogEntry;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Galleys\Galley;

final class SubmissionApiTest extends PublicationTestCase
{
    public function test_an_author_starts_a_submission(): void
    {
        $author = $this->actAs($this->userWithRole(Role::Author, $this->journal));
        $author->update([
            'given_name' => ['en' => 'Ada'], 'family_name' => ['en' => 'Lovelace'], 'affiliation' => ['en' => 'London'],
            'orcid' => 'https://orcid.org/0000-0002-1825-0097', 'is_orcid_verified' => true,
        ]);

        $id = $this->postJson("$this->url/submissions", ['locale' => 'fr_CA', 'title' => ['fr_CA' => 'Notes']])
            ->assertCreated()
            ->assertJsonPath('data.isDraft', true)
            ->assertJsonPath('data.title', 'Notes')
            ->assertJsonPath('data.submittedAt', null)
            ->assertJsonPath('data.can.submit', true)
            ->assertJsonPath('data.can.delete', true)
            ->assertJsonPath('data.can.viewWorkflow', false)
            ->json('data.id');

        $publication = Submission::find($id)->currentPublication;
        $contributor = $publication->contributors()->firstOrFail();
        $this->assertSame($this->section->id, $publication->section_id);
        $this->assertSame($contributor->id, $publication->primary_contact_id);
        $this->assertSame(['en' => 'Ada', 'fr_CA' => 'Ada'], $contributor->given_name->all());
        $this->assertSame('London', $contributor->affiliations->first()->name->in('fr_CA'));
        $this->assertTrue($contributor->is_orcid_verified);
        $this->assertCount(1, $contributor->roles);
    }

    public function test_whoever_has_no_role_becomes_an_author(): void
    {
        $user = $this->actAs(User::factory()->create()->fresh());
        $this->getJson("$this->url/submissionOptions")->assertOk()
            ->assertJsonPath('data.canStart', false)
            ->assertJsonPath('data.obstacle.code', 'not_an_author');
        $this->postJson("$this->url/submissions", ['locale' => 'en'])->assertConflict()->assertJsonPath('code', 'not_an_author');

        $group = UserGroup::factory()->inStages()->create(['role_id' => Role::Author, 'context_id' => $this->journal->id, 'permit_self_registration' => true]);

        $this->getJson("$this->url/submissionOptions")->assertOk()
            ->assertJsonPath('data.canStart', true)
            ->assertJsonPath('data.userGroups.0.id', $group->id)
            ->assertJsonPath('data.sections.0.id', $this->section->id);
        $this->postJson("$this->url/submissions", ['locale' => 'en'])->assertCreated();
        $this->assertTrue($user->memberships()->active()->where('user_group_id', $group->id)->exists());
    }

    public function test_closed_journals_and_sections_take_no_submissions(): void
    {
        $this->actAs($this->userWithRole(Role::Author, $this->journal));
        $restricted = Section::factory()->for($this->journal)->create(['editor_restricted' => true]);

        $this->postJson("$this->url/submissions", ['locale' => 'en', 'sectionId' => $restricted->id])->assertJsonValidationErrors('sectionId');
        $this->postJson("$this->url/submissions", ['locale' => 'de'])->assertJsonValidationErrors('locale');

        $elsewhere = Section::factory()->create();
        $this->postJson("$this->url/submissions", ['locale' => 'en', 'sectionId' => $elsewhere->id])->assertJsonValidationErrors('sectionId');

        $this->journal->update(['disable_submissions' => true]);
        $this->postJson("$this->url/submissions", ['locale' => 'en'])->assertConflict()->assertJsonPath('code', 'submissions_closed')
            ->assertJsonPath('detail', __('author.submit.notAccepting'));
        // Who can open it again reads where.
        $this->actAs($this->manager);
        $this->getJson("$this->url/submissionOptions")->assertJsonPath('data.obstacle.message', __('manager.setup.disableSubmissions.notAccepting'));
    }

    public function test_a_section_can_close_while_the_form_is_open(): void
    {
        $author = $this->actAs($this->userWithRole(Role::Author, $this->journal));
        $closing = Section::factory()->for($this->journal)->create();
        $submission = $this->draft($author);
        $closing->update(['is_inactive' => true]);

        $this->postJson("$this->url/submissions", ['locale' => 'en', 'sectionId' => $closing->id])
            ->assertJsonValidationErrors(['sectionId' => __('api.submission.400.inactiveSection')]);
        $this->patchJson($this->to($submission), ['sectionId' => $closing->id])
            ->assertJsonValidationErrors(['sectionId' => __('api.submission.400.inactiveSection')]);
    }

    public function test_managers_submit_in_their_role_also_if_it_has_no_stage(): void
    {
        $this->manager->memberships()->first()->userGroup->stages()->delete();
        $this->actAs($this->manager);
        $id = $this->postJson("$this->url/submissions", ['locale' => 'en'])->assertCreated()->json('data.id');
        $this->assertSame([Role::Manager], Submission::find($id)->stageAssignments->map(fn ($assignment) => $assignment->userGroup->role_id)->all());
        $this->assertSame(0, Submission::find($id)->currentPublication->contributors()->count());

        // Who is an author as well has no choice then, as before.
        $this->giveRole($this->manager, Role::Author, $this->journal);
        $this->getJson("$this->url/submissionOptions")->assertJsonCount(1, 'data.userGroups')->assertJsonPath('data.userGroups.0.role', 'author');
    }

    public function test_the_journal_can_ask_for_agreement_at_the_start(): void
    {
        $this->actAs($this->userWithRole(Role::Author, $this->journal));
        $this->journal->update(['submission_checklist' => ['en' => '<p>Read this</p>'], 'privacy_statement' => ['en' => '<p>Data</p>']]);

        $this->postJson("$this->url/submissions", ['locale' => 'en'])->assertJsonValidationErrors(['submissionRequirements', 'privacyConsent']);
        $this->postJson("$this->url/submissions", ['locale' => 'en', 'submissionRequirements' => true, 'privacyConsent' => true])->assertCreated();
    }

    public function test_the_wizard_says_what_is_missing(): void
    {
        $author = $this->actAs(User::factory()->create());
        $submission = $this->draft($author);
        $this->journal->update(['keywords' => MetadataRequirement::Required, 'data_citations' => MetadataRequirement::Required, 'funders' => MetadataRequirement::Required]);
        Genre::factory()->for($this->journal)->create(['required' => true, 'name' => ['en' => 'Article Text']]);
        $submission->currentPublication->update(['title' => [], 'abstract' => []]);
        $this->contributor($submission->currentPublication, ['given_name' => ['fr_CA' => 'Ada']]);

        $response = $this->getJson($this->to($submission, 'wizard'))->assertOk()
            ->assertJsonPath('data.canSubmit', false)
            ->assertJsonPath('data.step', 'files')
            ->assertJsonPath('data.steps.*.step', ['files', 'details', 'contributors', 'editors', 'review']);

        $this->assertEqualsCanonicalizing(
            ['files files', 'details title', 'details abstract', 'details keywords', 'details dataCitations', 'details funders', 'contributors contributors'],
            array_map(fn (array $problem) => "$problem[step] $problem[property]", $response->json('data.problems')),
        );

        $this->postJson($this->to($submission, 'submit'))->assertUnprocessable()
            ->assertJsonValidationErrors(['files', 'title.en', 'abstract.en', 'keywords.en', 'dataCitations', 'funders', 'contributors']);
        $this->assertTrue($submission->fresh()->isDraft());
    }

    public function test_the_wizard_offers_categories_if_authors_choose_them(): void
    {
        $submission = $this->draft($this->actAs(User::factory()->create()));
        Category::factory()->for($this->journal)->create(['title' => ['en' => 'Botany']]);

        $this->getJson($this->to($submission, 'wizard'))->assertOk()->assertJsonPath('data.categories', null);
        $this->journal->update(['submit_with_categories' => true]);
        $this->getJson($this->to($submission, 'wizard'))->assertOk()->assertJsonPath('data.categories.0.title.en', 'Botany');
    }

    public function test_an_author_submits(): void
    {
        Event::fake([SubmissionSubmitted::class]);
        $author = $this->actAs(User::factory()->create());
        $submission = $this->draft($author);
        $this->journal->update(['copyright_notice' => ['en' => '<p>Yours</p>']]);
        $this->patchJson($this->to($submission), ['commentsForTheEditors' => '<p>Please hurry</p>'])->assertOk()
            ->assertJsonPath('data.commentsForTheEditors', '<p>Please hurry</p>');

        $this->postJson($this->to($submission, 'submit'))->assertJsonValidationErrors('copyrightAgreed');
        $this->postJson($this->to($submission, 'submit'), ['copyrightAgreed' => true])->assertOk()
            ->assertJsonPath('data.isDraft', false)
            ->assertJsonPath('data.can.submit', false)
            ->assertJsonPath('data.can.delete', false);

        $submission->refresh();
        $this->assertNotNull($submission->date_submitted);
        $this->assertSame(1, $submission->tasks()->count());
        $this->assertTrue(EventLogEntry::query()->where('event_type', SubmissionLogEvent::Submitted)->exists());
        $agreed = EventLogEntry::query()->where('event_type', SubmissionLogEvent::CopyrightAgreed)->firstOrFail();
        $this->assertSame([$author->username, $author->name()], [$agreed->username, (string) $agreed->user_full_name]);
        Event::assertDispatchedTimes(SubmissionSubmitted::class, 1);

        // The journal decides whether authors can change something from now on.
        $this->patchJson($this->to($submission), ['commentsForTheEditors' => 'Late'])->assertForbidden();
        // From a second window, for example.
        $this->postJson($this->to($submission, 'submit'), ['copyrightAgreed' => true])->assertConflict()->assertJsonPath('code', 'already_submitted');
        $this->actAs($this->manager);
        $this->postJson($this->to($submission, 'submit'), ['copyrightAgreed' => true])->assertConflict()->assertJsonPath('code', 'already_submitted');
        $this->getJson($this->to($submission, 'wizard'))->assertConflict();
        $this->postJson($this->to($submission, 'saveForLater'), ['step' => 'files'])->assertConflict();
        $this->patchJson($this->to($submission), ['locale' => 'fr_CA'])->assertConflict();
    }

    public function test_authors_are_told_that_the_submission_has_arrived(): void
    {
        $author = $this->actAs(User::factory()->create());
        $submission = $this->draft($author);
        $this->journal->update(['contact_email' => 'journal@example.org', 'copy_submission_ack_address' => 'archive@example.org, nonsense', 'copy_submission_ack_primary_contact' => true]);
        $this->contributor($submission->currentPublication, ['email' => strtoupper($author->email)]);
        $this->contributor($submission->currentPublication, ['email' => 'coauthor@example.org']);
        $this->assign($this->userWithRole(Role::Author, $this->journal), $submission, Role::Author);

        $this->postJson($this->to($submission, 'submit'))->assertOk();

        Mail::assertQueued(SubmissionAcknowledgement::class, fn ($mail) => $mail->hasTo($author->email)
            && $mail->hasBcc('archive@example.org') && $mail->hasBcc('journal@example.org'));
        Mail::assertQueued(SubmissionAcknowledgementToOtherAuthors::class, 1);
        Mail::assertQueued(SubmissionAcknowledgementToOtherAuthors::class, fn ($mail) => $mail->hasTo('coauthor@example.org')
            && $mail->submitterName() === $author->name());
    }

    public function test_editors_read_what_the_author_wrote_to_them(): void
    {
        $author = $this->actAs(User::factory()->create());
        $submission = $this->draft($author);
        $editor = tap(User::factory()->create(), fn (User $user) => $this->assign($user, $submission, Role::SectionEditor));
        $disabled = tap(User::factory()->create(['disabled' => true]), fn (User $user) => $this->assign($user, $submission, Role::SectionEditor));
        $submission->update(['comments_for_the_editors' => '<p>Please hurry</p>']);

        $this->postJson($this->to($submission, 'submit'))->assertOk();

        Mail::assertQueued(TaskNotice::class, 1);
        Mail::assertQueued(TaskNotice::class, fn (TaskNotice $mail) => $mail->hasTo($editor->email));
        Mail::assertQueued(EditorAssigned::class, 1);
        Mail::assertNotQueued(EditorAssigned::class, fn (EditorAssigned $mail) => $mail->hasTo($disabled->email));
        Mail::assertNotQueued(SubmissionNeedsEditor::class);
    }

    public function test_managers_are_asked_for_an_editor_if_the_only_one_cannot_sign_in(): void
    {
        $submission = $this->draft($this->actAs(User::factory()->create()));
        $this->assign(User::factory()->create(['disabled' => true]), $submission, Role::SectionEditor);

        $this->postJson($this->to($submission, 'submit'))->assertOk();

        Mail::assertQueued(SubmissionNeedsEditor::class, fn (SubmissionNeedsEditor $mail) => $mail->hasTo($this->manager->email));
    }

    public function test_a_draft_is_kept_for_later(): void
    {
        $author = $this->actAs(User::factory()->create());
        $submission = $this->draft($author);

        $this->postJson($this->to($submission, 'saveForLater'), ['step' => 'nowhere'])->assertJsonValidationErrors('step');
        $this->postJson($this->to($submission, 'saveForLater'), ['step' => 'contributors'])->assertOk()->assertJsonPath('data.step', 'contributors');
        Mail::assertQueued(SubmissionSavedForLater::class, fn ($mail) => $mail->hasTo($author->email));

        // The link is for the author, whoever saves it.
        $this->actAs($this->manager);
        $this->postJson($this->to($submission, 'saveForLater'), ['step' => 'review'])->assertOk()
            ->assertJsonPath('data.savedLinkTo', [$author->email])
            ->assertJsonPath('data.confirmationTo', [$author->email]);
        Mail::assertQueued(SubmissionSavedForLater::class, 2);
        Mail::assertNotQueued(SubmissionSavedForLater::class, fn ($mail) => $mail->hasTo($this->manager->email));

        $this->journal->update(['submission_acknowledgement' => 'off']);
        $this->getJson($this->to($submission, 'wizard'))->assertJsonPath('data.confirmationTo', []);
    }

    public function test_an_editor_who_submits_alone_gets_the_link(): void
    {
        $this->actAs($this->manager);
        $submission = Submission::factory()->draft()->for($this->journal)->create();
        $this->assign($this->manager, $submission, Role::Manager);

        $this->postJson($this->to($submission, 'saveForLater'), ['step' => 'files'])->assertOk()
            ->assertJsonPath('data.savedLinkTo', [$this->manager->email])
            ->assertJsonPath('data.confirmationTo', []);
        Mail::assertQueued(SubmissionSavedForLater::class, fn ($mail) => $mail->hasTo($this->manager->email));
    }

    public function test_assistants_do_not_fill_in_a_draft(): void
    {
        $submission = $this->draft(User::factory()->create());
        $assistant = tap(User::factory()->create(), fn (User $user) => $this->assign($user, $submission, Role::Assistant, ['can_change_metadata' => true]));
        $editor = tap(User::factory()->create(), fn (User $user) => $this->assign($user, $submission, Role::SectionEditor, ['can_change_metadata' => true]));

        $this->actAs($assistant);
        $this->getJson($this->to($submission))->assertOk()->assertJsonPath('data.can.submit', false);
        $this->getJson($this->to($submission, 'wizard'))->assertForbidden();
        $this->postJson($this->to($submission, 'submit'))->assertForbidden();
        $this->patchJson($this->to($submission), ['commentsForTheEditors' => 'Hi'])->assertForbidden();
        $this->patchJson($this->toPublication($submission->currentPublication), ['title' => ['en' => 'Mine']])->assertForbidden();

        $this->actAs($editor);
        $this->getJson($this->to($submission, 'wizard'))->assertOk();
        $this->patchJson($this->toPublication($submission->currentPublication), ['title' => ['en' => 'Better']])->assertOk();
    }

    public function test_language_and_section_of_a_draft_can_change(): void
    {
        $submission = $this->draft($this->actAs(User::factory()->create()));
        $other = Section::factory()->for($this->journal)->create();
        $person = $this->contributor($submission->currentPublication, ['given_name' => ['en' => 'Ada'], 'family_name' => ['en' => 'Lovelace']]);

        $this->patchJson($this->to($submission), ['locale' => 'fr_CA', 'sectionId' => $other->id])->assertOk()
            ->assertJsonPath('data.locale', 'fr_CA')->assertJsonPath('data.section.id', $other->id);
        // Nothing is copied: the author is asked for what is missing in the new language.
        $this->assertNull($person->fresh()->given_name->in('fr_CA'));
        $this->assertStringContainsString(
            __('submission.wizard.missingContributorLanguage', ['language' => 'Français (Canada)']),
            (string) collect($this->getJson($this->to($submission, 'wizard'))->json('data.problems'))->where('property', 'contributors')->value('message'),
        );

        $this->patchJson($this->to($submission), ['sectionId' => Section::factory()->create()->id])->assertJsonValidationErrors('sectionId');
    }

    public function test_the_language_of_a_submission_changes_with_its_texts(): void
    {
        $submission = $this->submission();
        $author = $this->author($submission);
        $this->actAs($author);
        $this->putJson($this->to($submission, 'language'), ['locale' => 'fr_CA', 'title' => 'Titre', 'abstract' => 'Texte'])->assertForbidden();

        $this->actAs($this->manager);
        $this->putJson($this->to($submission, 'language'), ['locale' => 'fr_CA'])->assertJsonValidationErrors(['title', 'abstract']);
        $this->putJson($this->to($submission, 'language'), ['locale' => 'fr_CA', 'title' => 'Titre', 'abstract' => '<p>Texte</p>'])->assertOk()
            ->assertJsonPath('data.locale', 'fr_CA')
            ->assertJsonPath('data.can.changeLanguage', true);
        $this->assertSame('Titre', $submission->fresh()->currentPublication->title->in('fr_CA'));

        $this->postJson($this->toPublication($submission->currentPublication, 'publish'))->assertOk();
        $this->getJson($this->to($submission))->assertJsonPath('data.can.changeLanguage', false);
        $this->putJson($this->to($submission, 'language'), ['locale' => 'en', 'title' => 'T', 'abstract' => 'A'])->assertConflict()
            ->assertJsonPath('code', 'language_is_fixed');
    }

    public function test_authors_delete_only_their_drafts(): void
    {
        $author = $this->actAs(User::factory()->create());
        $draft = $this->draft($author);
        $submitted = $this->submission();
        $this->assign($author, $submitted, Role::Author);

        $this->deleteJson($this->to($submitted))->assertForbidden();
        $this->deleteJson($this->to($draft))->assertNoContent();
        $this->getJson($this->to($draft))->assertNotFound();
    }

    public function test_deleting_leaves_nothing_behind(): void
    {
        $submission = $this->submission(['keywords' => ['en' => [['name' => 'x']]]]);
        $round = ReviewRound::factory()->for($submission)->create();
        ReviewAssignment::factory()->create(['submission_id' => $submission->id, 'review_round_id' => $round->id]);
        $file = SubmissionFile::factory()->for($submission)->create();
        $this->contributor($submission->currentPublication);
        $kept = $this->submission(['keywords' => ['en' => [['name' => 'y']]]]);

        $this->actAs($this->userWithRole(Role::SectionEditor, $this->journal));
        $this->deleteJson($this->to($submission))->assertForbidden();
        $this->actAs($this->manager);
        $this->deleteJson($this->to($submission))->assertNoContent();

        foreach (['submissions', 'review_rounds', 'review_assignments', 'submission_files'] as $table) {
            $this->assertDatabaseMissing($table, ['submission_id' => $submission->id]);
        }
        $this->assertDatabaseMissing('publications', ['submission_id' => $submission->id]);
        $this->assertDatabaseMissing('controlled_vocabs', ['assoc_id' => $submission->current_publication_id, 'assoc_type' => $submission->currentPublication->getMorphClass()]);
        $this->assertDatabaseMissing('files', ['file_id' => $file->file_id]);
        $this->assertCount(1, $kept->fresh()->currentPublication->keywords->in('en'));
    }

    public function test_what_is_online_cannot_be_deleted(): void
    {
        $this->actAs($this->manager);
        $submission = $this->submission();
        $this->postJson($this->toPublication($submission->currentPublication, 'publish'))->assertOk();

        $this->deleteJson($this->to($submission))->assertConflict()->assertJsonPath('code', 'unpublish_first');
    }

    public function test_who_sees_a_submission(): void
    {
        $submission = $this->submission();

        $this->getJson($this->to($submission))->assertUnauthorized();
        $this->actAs($this->userWithRole(Role::Author, $this->journal));
        $this->getJson($this->to($submission))->assertForbidden();
        $this->actAs($this->manager);
        $this->getJson($this->to($submission))->assertOk()->assertJsonPath('data.can.viewWorkflow', true);

        $elsewhere = Submission::factory()->create();
        $this->getJson("$this->url/submissions/$elsewhere->id")->assertNotFound();
        $this->getJson("$this->url/submissions/$submission->id/publications/$elsewhere->current_publication_id")->assertNotFound();
    }

    public function test_authors_find_their_submissions(): void
    {
        $author = $this->userWithRole(Role::Author, $this->journal);
        $draft = $this->draft($author);
        $active = $this->submission(['title' => ['en' => 'On whales']]);
        $published = $this->submission();
        $published->update(['status' => SubmissionStatus::Published]);
        $revising = $this->submission(stage: WorkflowStage::Review);
        ReviewRound::factory()->for($revising)->create(['round' => 1, 'status' => 7]);
        ReviewRound::factory()->for($revising)->create(['round' => 2, 'status' => 1]);
        foreach ([$active, $published, $revising] as $submission) {
            $this->assign($author, $submission, Role::Author);
        }
        $this->submission();
        $this->actAs($author);

        $list = fn (string $query) => $this->getJson("$this->url/me/submissions?$query")->assertOk()->json('data.*.id');
        $this->assertEqualsCanonicalizing([$draft->id, $active->id, $revising->id], $list('view=active'));
        $this->assertSame([$draft->id], $list('view=incomplete'));
        $this->assertSame([$published->id], $list('view=published'));
        $this->assertSame([$revising->id], $list('view=revisionsRequested'));
        $this->assertSame([$active->id], $list('search=WHALES'));
        $this->assertSame([$active->id], $list("search=$active->id&perPage=5&sort=-submittedAt"));

        $this->getJson("$this->url/me/submissionViews")->assertOk()
            ->assertJsonPath('data.0', ['view' => 'active', 'label' => 'Active submissions', 'count' => 3]);
        $this->getJson("$this->url/me/submissions?view=revisionsRequested")->assertJsonPath('data.0.reviewRound.round', 2);
        $this->getJson("$this->url/me/submissions?view=all")->assertJsonValidationErrors('view');
    }

    public function test_authors_filter_their_submissions(): void
    {
        $author = $this->userWithRole(Role::Author, $this->journal);
        $other = Section::factory()->for($this->journal)->create();
        [$old, $new] = [$this->submission(['section_id' => $other->id]), $this->submission()];
        $old->update(['date_last_activity' => now()->subDays(20)]);
        $this->assign($author, $old, Role::Author);
        $this->assign($author, $new, Role::Author);
        $this->actAs($author);

        $list = fn (string $query) => $this->getJson("$this->url/me/submissions?$query")->assertOk()->json('data.*.id');
        $this->assertSame([$old->id], $list("sectionIds[]=$other->id"));
        $this->assertSame([$old->id], $list('daysInactive=10'));
        $this->assertSame([], $list('issueIds[]='.Issue::factory()->for($this->journal)->create()->id));
        $foreign = Section::factory()->create();
        $this->getJson("$this->url/me/submissions?sectionIds[]=$foreign->id")->assertUnprocessable()->assertJsonValidationErrors('sectionIds.0');
    }

    public function test_the_list_tells_authors_what_they_have_to_do(): void
    {
        $author = $this->userWithRole(Role::Author, $this->journal);
        $draft = $this->draft($author);
        $review = $this->submission(stage: WorkflowStage::Review);
        $round = ReviewRound::factory()->for($review)->create(['round' => 1, 'status' => ReviewRoundStatus::PendingReviews]);
        $copyediting = $this->submission(stage: WorkflowStage::Copyediting);
        array_map(fn (Submission $submission) => $this->assign($author, $submission, Role::Author), [$review, $copyediting]);
        $this->actAs($author);
        $notices = fn (Submission $submission, string $view = 'active') => collect($this->getJson("$this->url/me/submissions?view=$view")->assertOk()->json('data'))->firstWhere('id', $submission->id)['notices'];

        $this->assertSame([['code' => 'incomplete', 'text' => 'Complete submission', 'isAction' => true]], $notices($draft));
        $this->assertSame([['code' => 'copyeditedFiles', 'text' => 'Copyedited Files Uploaded: 0', 'isAction' => false]], $notices($copyediting));
        $this->assertSame([['code' => 'underReview', 'text' => 'Review update 0/0', 'isAction' => false]], $notices($review));
        $round->update(['status' => ReviewRoundStatus::RevisionsRequested]);
        $this->assertSame([['code' => 'revisionsRequested', 'text' => 'Revision requested', 'isAction' => true]], $notices($review));
        $round->update(['status' => ReviewRoundStatus::RevisionsSubmitted]);
        $this->assertSame(['underReview'], array_column($notices($review), 'code'));
        $review->update(['status' => SubmissionStatus::Declined]);
        $this->assertSame([], $notices($review, 'declined'));
    }

    public function test_authors_follow_the_reviews_but_see_only_who_wrote_what_they_can_read(): void
    {
        $author = $this->userWithRole(Role::Author, $this->journal);
        $submission = $this->submission(stage: WorkflowStage::Review);
        $this->assign($author, $submission, Role::Author);
        $round = ReviewRound::factory()->for($submission)->create(['status' => ReviewRoundStatus::ReviewsReady]);
        $review = fn (string $name, array $attributes) => ReviewAssignment::factory()->create([
            'submission_id' => $submission->id, 'review_round_id' => $round->id, 'review_method' => ReviewMethod::Open,
            'reviewer_id' => User::factory()->create(['given_name' => ['en' => $name], 'family_name' => ['en' => 'Reviewer']])->id,
            ...$attributes,
        ]);
        $confirmed = ['date_completed' => now(), 'considered' => ReviewConsideration::Considered, 'date_considered' => now()];
        $review('Released', $confirmed);
        $review('Anonymous', ['review_method' => ReviewMethod::Anonymous, ...$confirmed]);
        $review('Unread', ['date_completed' => now()]);
        $review('Busy', ['date_confirmed' => now()]);
        $review('Refusing', ['declined' => true]);
        $review('Withdrawn', ['cancelled' => true]);

        $this->actAs($author);
        $response = $this->getJson("$this->url/me/submissions?view=active")->assertOk()
            ->assertJsonPath('data.0.notices.0.text', 'Review update 3/4')
            ->assertJsonPath('data.0.openReviews.*.reviewer.name', ['Released Reviewer']);
        array_map(fn (string $name) => $response->assertDontSee($name), ['Anonymous', 'Unread', 'Busy', 'Refusing', 'Withdrawn']);

        $round->update(['status' => ReviewRoundStatus::RevisionsRequested]);
        $this->getJson("$this->url/me/submissions?view=active")->assertJsonPath('data.0.openReviews', []);
    }

    public function test_a_submission_tells_which_stages_are_open_and_what_is_missing(): void
    {
        $submission = $this->submission(stage: WorkflowStage::Copyediting);
        $copyeditor = $this->userWithRole(Role::Assistant, $this->journal);
        $codes = fn () => $this->getJson($this->to($submission))->assertOk()->json('data.notices.*.code');

        $this->actAs($this->manager);
        $this->getJson($this->to($submission))->assertJsonPath('data.stages.*.stage', ['submission', 'review', 'copyediting', 'production'])
            ->assertJsonPath('data.stages.3', ['stage' => 'production', 'label' => 'Production', 'hasRounds' => false, 'can' => ['view' => true, 'viewWorkflow' => true]]);
        $this->getJson($this->to($submission))->assertJsonPath('data.publications.0.url', null)
            ->assertJsonPath('data.languageName', 'English')
            ->assertJsonPath('data.can.managePublicationFee', true);
        $this->assertStringEndsWith("article/view/$submission->id/version/$submission->current_publication_id", $this->getJson($this->to($submission))->json('data.publications.0.previewUrl'));
        // The others who manage do not need to look after it.
        $this->assertSame([], $codes());
        $this->assign($this->manager, $submission, Role::Manager);
        $this->assertSame(['assignCopyeditor'], $codes());
        $this->assign($copyeditor, $submission, Role::Assistant, stages: [WorkflowStage::Copyediting]);
        $this->assertSame(['awaitingCopyedits'], $codes());
        SubmissionFile::factory()->create(['submission_id' => $submission->id, 'file_stage' => FileStage::Copyedited]);
        $this->assertSame([], $codes());
        $submission->update(['stage_id' => WorkflowStage::Production]);
        $this->assertSame(['assignProductionUser'], $codes());
        Galley::factory()->create(['publication_id' => $submission->current_publication_id]);
        $this->assertSame([], $codes());

        $this->actAs($copyeditor);
        $this->getJson($this->to($submission))->assertJsonPath('data.stages.*.can.view', [false, false, true, false])->assertJsonPath('data.notices', []);
        $this->actAs($this->author($submission));
        $this->getJson($this->to($submission))->assertJsonPath('data.stages.*.can.viewWorkflow', [false, false, false, false])->assertJsonPath('data.notices', []);
    }

    public function test_authors_read_what_the_editors_wrote_to_them(): void
    {
        $submission = $this->submission();
        $author = $this->author($submission);
        $letter = fn (EmailLogEvent $type, User $to) => EmailLogEntry::factory()
            ->create(['assoc_type' => $submission->getMorphClass(), 'assoc_id' => $submission->id, 'event_type' => $type, 'subject' => "To $to->username", 'body' => '<p>Dear author</p><script>1</script>'])
            ->recipientUsers()->attach($to);
        $letter(EmailLogEvent::EditorToAuthor, $author);
        $letter(EmailLogEvent::SubmissionAcknowledgement, $author);
        $letter(EmailLogEvent::EditorToAuthor, $this->manager);

        $this->actAs($author);
        $this->getJson("{$this->to($submission)}/letters")->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.subject', "To $author->username")
            ->assertJsonPath('data.0.body', '<p>Dear author</p>');
        $this->actAs($this->userWithRole(Role::Author, $this->journal));
        $this->getJson("{$this->to($submission)}/letters")->assertForbidden();
    }

    public function test_a_longer_list_needs_no_more_queries(): void
    {
        $author = $this->actAs($this->userWithRole(Role::Author, $this->journal));
        $add = function () use ($author) {
            $submission = $this->submission(stage: WorkflowStage::Review);
            $round = ReviewRound::factory()->for($submission)->create(['status' => ReviewRoundStatus::ReviewsReady]);
            ReviewAssignment::factory()->create([
                'submission_id' => $submission->id, 'review_round_id' => $round->id, 'review_method' => ReviewMethod::Open,
                'date_completed' => now(), 'considered' => ReviewConsideration::Considered, 'date_considered' => now(),
            ]);
            $this->contributor($submission->currentPublication);
            $this->assign($author, $submission, Role::Author);
        };
        $count = function () {
            app(AccessResolver::class)->forget();

            return count($this->queriesOf(fn () => $this->getJson("$this->url/me/submissions")->assertOk()));
        };

        $add();
        $add();
        $count();
        $few = $count();
        array_map(fn () => $add(), range(1, 5));

        $this->assertSame($few, $count());
    }
}
