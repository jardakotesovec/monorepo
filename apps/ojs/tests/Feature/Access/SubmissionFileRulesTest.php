<?php

namespace Tests\Feature\Access;

use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Access\SubmissionFileRules;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Galleys\Galley;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class SubmissionFileRulesTest extends TestCase
{
    use RefreshDatabase;

    private Submission $submission;

    private ReviewRound $round;

    private ReviewAssignment $review;

    /** @var array<string, SubmissionFile> one of each stage */
    private array $files;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->submission = Submission::factory()->create();
        $this->round = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
        $this->review = ReviewAssignment::factory()->create(['review_round_id' => $this->round->id]);

        $discussion = EditorialTask::factory()->create(['assoc_id' => $this->submission->id]);
        $message = Note::factory()->create(['assoc_type' => $discussion->getMorphClass(), 'assoc_id' => $discussion->id]);
        $note = Note::factory()->create(['assoc_id' => $this->submission->id]);
        $publication = $this->submission->currentPublication;

        foreach (FileStage::used() as $stage) {
            $this->files[$stage->name] = $this->file($stage, match ($stage) {
                FileStage::ReviewFile, FileStage::ReviewRevision, FileStage::DecisionAttachment => $this->round,
                FileStage::ReviewAttachment => $this->review,
                FileStage::Discussion => $message,
                FileStage::Note => $note,
                FileStage::Galley => Galley::factory()->remote()->create(['publication_id' => $publication->id]),
                FileStage::Jats, FileStage::BodyText, FileStage::Media => $publication,
                FileStage::Dependent => $this->files['Galley'],
                default => null,
            });
        }
    }

    public function test_a_manager_works_with_all_files(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->submission->context);

        $this->assertSees($manager, ...array_keys($this->files));

        foreach ($this->files as $name => $file) {
            $this->assertTrue($this->rules($manager)->canReplace($file), $name);
            $this->assertTrue($this->rules($manager)->showsUploader($file), $name);
        }
    }

    public function test_an_assistant_works_with_the_files_of_the_stages_of_the_role(): void
    {
        $this->assign($copyeditor = $this->user(), $this->submission, Role::Assistant, stages: [WorkflowStage::Copyediting]);

        $this->assertSees($copyeditor, 'CopyeditingDraft', 'Copyedited', 'Note');
        $this->assertFalse($this->rules($copyeditor)->canReplace($this->files['Submission']));
        $this->assertTrue($this->rules($copyeditor)->canReplace($this->files['Copyedited']));
    }

    public function test_parts_of_a_version_are_changed_only_by_those_who_may_change_its_metadata(): void
    {
        $this->assign($editor = $this->user(), $this->submission, Role::Assistant, ['can_change_metadata' => true], [WorkflowStage::Production]);
        $this->assign($layoutEditor = $this->user(), $this->submission, Role::Assistant, stages: [WorkflowStage::Production]);

        foreach (['Jats', 'BodyText', 'Media'] as $name) {
            $this->assertTrue($this->rules($editor)->canReplace($this->files[$name]), $name);
            $this->assertTrue($this->rules($layoutEditor)->canView($this->files[$name]), $name);
            $this->assertFalse($this->rules($layoutEditor)->canUpdate($this->files[$name]), $name);
            $this->assertFalse($this->rules($layoutEditor)->canAdd($this->files[$name]->file_stage, $this->submission->currentPublication), $name);
        }

        $this->assertTrue($this->rules($layoutEditor)->canReplace($this->files['ProductionReady']));
    }

    public function test_an_author_reads_what_is_meant_for_authors(): void
    {
        $this->assign($author = $this->user(), $this->submission, Role::Author);

        $this->assertSees($author, 'Submission', 'ReviewRevision', 'DecisionAttachment', 'Copyedited', 'Galley', 'Dependent', 'Jats', 'BodyText', 'Media');

        foreach ($this->files as $name => $file) {
            $this->assertFalse($this->rules($author)->canReplace($file), $name);
            $this->assertFalse($this->rules($author)->canCopy($file), $name);
            $this->assertFalse($this->rules($author)->showsUploader($file), $name);
        }
    }

    public function test_an_author_hands_in_files_while_the_submission_is_a_draft(): void
    {
        $this->submission->update(['submission_progress' => 'files']);
        $this->assign($author = $this->user(), $this->submission, Role::Author);

        $this->assertTrue($this->rules($author)->canAdd(FileStage::Submission));
        $this->assertTrue($this->rules($author)->canReplace($this->files['Submission']));

        $this->submission->update(['submission_progress' => '']);
        $this->files['Submission']->update(['uploader_user_id' => $author->id]);

        $this->assertFalse($this->rules($author)->canAdd(FileStage::Submission));
        $this->assertFalse($this->rules($author)->canReplace($this->files['Submission']));
        $this->assertTrue($this->rules($author)->canUpdate($this->files['Submission']), 'the metadata of own files');
    }

    public function test_an_author_sends_revisions_only_in_the_last_round_and_after_they_were_asked_for(): void
    {
        $this->assign($author = $this->user(), $this->submission, Role::Author);
        $this->assertFalse($this->rules($author)->canAdd(FileStage::ReviewRevision, $this->round));

        Decision::factory()->inReview($this->round, DecisionType::RequestRevisions)->create();
        $this->assertTrue($this->rules($author)->canAdd(FileStage::ReviewRevision, $this->round));
        $this->assertTrue($this->rules($author)->canReplace($this->files['ReviewRevision']));
        $this->assertFalse($this->rules($author)->canAdd(FileStage::ReviewFile, $this->round));

        $next = ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'round' => 2]);
        $this->assertFalse($this->rules($author)->canAdd(FileStage::ReviewRevision, $this->round));
        $this->assertFalse($this->rules($author)->canAdd(FileStage::ReviewRevision, $next));
    }

    public function test_an_author_reads_attachments_of_reviews_that_are_shared_or_open(): void
    {
        $this->assign($author = $this->user(), $this->submission, Role::Author);
        $file = $this->files['ReviewAttachment'];
        $this->assertFalse($this->rules($author)->canView($file));

        $file->update(['viewable' => true, 'name' => ['en' => 'Review by Rita Reviewer.pdf']]);
        $this->assertTrue($this->rules($author)->canView($file));
        $this->assertStringNotContainsString('Rita', $this->rules($author)->nameFor($file));

        $file->update(['viewable' => false]);
        $this->review->update(['review_method' => ReviewMethod::Open]);
        $this->assertFalse($this->rules($author)->canView($file), 'not before the editor has confirmed the review');

        $this->review->update(['considered' => ReviewConsideration::Considered, 'date_considered' => now(), 'date_completed' => now()]);
        $this->assertTrue($this->rules($author)->canView($file));
        $this->assertStringContainsString('Rita', $this->rules($author)->nameFor($file));

        $this->review->update(['cancelled' => true]);
        $this->assertFalse($this->rules($author)->canView($file), 'not of a review that the editors did without');
    }

    public function test_a_reviewer_reads_the_given_files_without_learning_who_wrote_them(): void
    {
        $reviewer = $this->reviewer();
        $this->files['ReviewFile']->update(['name' => ['en' => 'Ana Author.pdf']]);
        $this->assertSees($reviewer, 'ReviewAttachment');

        $this->files['ReviewFile']->reviewAssignments()->attach($this->review->id);

        $this->assertSees($reviewer, 'ReviewFile', 'ReviewAttachment');
        $this->assertStringNotContainsStringIgnoringCase('ana', $this->rules($reviewer)->nameFor($this->files['ReviewFile']));
        $this->assertFalse($this->rules($reviewer)->showsUploader($this->files['ReviewFile']));
        $this->assertFalse($this->rules($reviewer)->canReplace($this->files['ReviewFile']));

        $this->review->update(['review_method' => ReviewMethod::Open]);
        $this->assertSame('Ana Author.pdf', $this->rules($reviewer)->nameFor($this->files['ReviewFile']));
    }

    public function test_the_journal_can_keep_files_back_until_the_review_is_accepted(): void
    {
        $this->submission->context->update(['restrict_reviewer_file_access' => true]);
        $this->files['ReviewFile']->reviewAssignments()->attach($this->review->id);
        $reviewer = $this->reviewer();

        $this->assertFalse($this->rules($reviewer)->canView($this->files['ReviewFile']));

        $this->review->update(['date_confirmed' => now()]);
        $this->assertTrue($this->rules($reviewer)->canView($this->files['ReviewFile']));
    }

    public function test_a_reviewer_attaches_files_to_the_own_review_while_writing_it(): void
    {
        $reviewer = $this->reviewer();
        $this->submission->update(['stage_id' => WorkflowStage::Review]);
        $this->assertFalse($this->rules($reviewer)->canAdd(FileStage::ReviewAttachment, $this->review));
        $this->review->update(['date_confirmed' => now()]);
        $other = ReviewAssignment::factory()->create(['review_round_id' => $this->round->id]);
        $foreign = $this->file(FileStage::ReviewAttachment, $other);

        $this->assertTrue($this->rules($reviewer)->canAdd(FileStage::ReviewAttachment, $this->review));
        $this->assertTrue($this->rules($reviewer)->canReplace($this->files['ReviewAttachment']));
        $this->assertFalse($this->rules($reviewer)->canAdd(FileStage::ReviewAttachment, $other));
        $this->assertFalse($this->rules($reviewer)->canView($foreign));

        $this->submission->update(['stage_id' => WorkflowStage::Copyediting]);
        $this->assertFalse($this->rules($reviewer)->canAdd(FileStage::ReviewAttachment, $this->review));
        $this->submission->update(['stage_id' => WorkflowStage::Review]);

        $this->review->update(['date_completed' => now()]);
        $this->assertTrue($this->rules($reviewer)->canView($this->files['ReviewAttachment']));
        $this->assertFalse($this->rules($reviewer)->canAdd(FileStage::ReviewAttachment, $this->review));
        $this->assertFalse($this->rules($reviewer)->canReplace($this->files['ReviewAttachment']));

        $this->review->update(['cancelled' => true]);
        $this->assertFalse($this->rules($reviewer)->canView($this->files['ReviewAttachment']));
    }

    public function test_files_of_a_discussion_are_for_those_who_take_part(): void
    {
        $this->assign($author = $this->user(), $this->submission, Role::Author);
        $this->assertFalse($this->rules($author)->canView($this->files['Discussion']));

        EditorialTask::query()->sole()->participants()->create(['user_id' => $author->id, 'is_responsible' => false]);

        $this->assertTrue($this->rules($author)->canView($this->files['Discussion']));
        $this->assertFalse($this->rules($author)->canReplace($this->files['Discussion']));
        $this->files['Discussion']->update(['uploader_user_id' => $author->id]);
        $this->assertTrue($this->rules($author)->canReplace($this->files['Discussion']));
    }

    public function test_a_manager_who_wrote_the_submission_does_not_see_the_reviews(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->submission->context);
        $this->assign($manager, $this->submission, Role::Author);

        $this->assertFalse($this->rules($manager)->canView($this->files['ReviewAttachment']));
        $this->assertFalse($this->rules($manager)->showsUploader($this->files['ReviewAttachment']));
    }

    public function test_somebody_without_access_sees_nothing(): void
    {
        $this->assertSees($this->userWithRole(Role::Author, $this->submission->context));
        $this->assertSees($this->userWithRole(Role::Reviewer, $this->submission->context));
        $this->assertSees($this->userWithRole(Role::Manager, Submission::factory()->create()->context));
    }

    /** That canView() says so, and the query too. */
    private function assertSees(User $user, string ...$stages): void
    {
        $rules = $this->rules($user);
        $canView = array_keys(array_filter($this->files, fn (SubmissionFile $file) => $rules->canView($file)));
        $this->assertEqualsCanonicalizing($stages, $canView);

        $query = $this->submission->files();
        $rules->onlyVisible($query->getQuery());
        $this->assertEqualsCanonicalizing(
            array_values(array_diff($stages, ['Dependent'])),
            $query->get()->map(fn (SubmissionFile $file) => $file->file_stage->name)->all(),
        );
    }

    private function rules(User $user): SubmissionFileRules
    {
        app(AccessResolver::class)->forget();

        return $user->fileRulesFor($this->submission);
    }

    private function user(): User
    {
        return User::factory()->create()->fresh();
    }

    private function reviewer(): User
    {
        $reviewer = $this->userWithRole(Role::Reviewer, $this->submission->context);
        $this->review->update(['reviewer_id' => $reviewer->id]);

        return $reviewer;
    }

    private function file(FileStage $stage, ?Model $owner): SubmissionFile
    {
        $file = SubmissionFile::factory()->inStage($stage)->create([
            'submission_id' => $this->submission->id,
            'assoc_type' => $owner?->getMorphClass(),
            'assoc_id' => $owner?->getKey(),
        ]);

        return $file;
    }
}
