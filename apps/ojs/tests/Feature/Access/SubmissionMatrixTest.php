<?php

namespace Tests\Feature\Access;

use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Actions\Tasks\CreateTask;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Tasks\TaskInput;
use Tests\Feature\Workflow\WorkflowTestCase;

/**
 * Who may do what with a submission, for everybody who could try.
 *
 * Each row is a thing to do and those who may. They do it with valid data and
 * it works; everybody else is refused. Workflow\AccessTest has all addresses,
 * but fewer people and no data.
 */
final class SubmissionMatrixTest extends WorkflowTestCase
{
    /** Nobody of them ever gets anything. */
    private const string STRANGERS = 'guest reader otherAuthor idleReviewer unassignedEditor formerEditor subscriptionManager managerElsewhere declinedReviewer cancelledReviewer';

    private const string AUTHORS = 'author coAuthor managerWhoWrote';

    /** Work on it as editors, with all rights but those that a row leaves out. */
    private const string EDITORS = 'editor adviser manager admin';

    /** The funding coordinator works in the stage of the review, the copyeditor does not. */
    private const string TEAM = self::EDITORS.' funding copyeditor';

    /** Double anonymous are blindReviewer and invitedReviewer. */
    private const string REVIEWERS = 'blindReviewer invitedReviewer anonymousReviewer openReviewer managerWhoReviews';

    /** @var array<string, User|null> */
    private array $people = [];

    /** @var array<string, int> what stands in braces in the addresses and data */
    private array $ids = [];

    /** @return array<string, array{string, string, string}> address, those who may */
    public static function reading(): array
    {
        return array_map(fn (array $row) => ['GET', $row[0], $row[1]], [
            'the submission' => ['', self::TEAM.' '.self::AUTHORS.' '.self::REVIEWERS],
            'who wrote it' => ['publications/{publication}/contributors', self::TEAM.' '.self::AUTHORS.' anonymousReviewer openReviewer'],
            'the complete record' => ['publications/{publication}/dataCitations', self::EDITORS.' funding '.self::AUTHORS],
            'date, licence and the like' => ['publications/{publication}/publishing', 'editor manager admin managerWhoWrote managerWhoReviews'],
            'who works on it' => ['participants', self::TEAM.' managerWhoWrote managerWhoReviews'],
            'what happened' => ['activity', self::EDITORS.' managerWhoWrote'],
            'the notes of the editors' => ['notes', self::EDITORS.' managerWhoWrote'],
            'who reviews it' => ['reviewAssignments', self::EDITORS.' funding'],
            'a review with the comments for the editors' => ['reviewAssignments/{review}/review', self::EDITORS.' funding'],
            'the reviews for the authors' => ['reviews', self::EDITORS.' funding '.self::AUTHORS],
            'the publication fee' => ['publicationFee', 'editor manager admin'],
            'the library' => ['libraryFiles', self::TEAM.' '.self::AUTHORS],
            'a discussion of author and editor' => ['tasks/{discussion}', 'author editor manager admin'],
            'the file of the author' => ['files/{manuscript}/content', self::EDITORS.' funding '.self::AUTHORS],
            'a file for the reviewers' => ['files/{fileForReview}/content', self::EDITORS.' funding managerWhoWrote '.self::REVIEWERS],
            'what this file was before, perhaps with names' => ['files/{fileForReview}/revisions', self::EDITORS.' funding managerWhoWrote'],
            'the same, the file' => ['files/{fileForReview}/revisions/{revision}/content', self::EDITORS.' funding managerWhoWrote'],
            'a file of a reviewer' => ['files/{report}/content', self::EDITORS.' funding blindReviewer'],
        ]);
    }

    /** @return array<string, array{string, string, string, array<string, mixed>}> method, address, those who may, data */
    public static function writing(): array
    {
        $letter = ['subject' => 'Advice', 'body' => '<p>Take it.</p>'];

        return [
            'change the metadata' => ['PATCH', 'publications/{publication}', 'editor adviser manager admin managerWhoWrote', ['pages' => '1-2']],
            'add an author' => ['POST', 'publications/{publication}/contributors', 'editor adviser manager admin managerWhoWrote', [
                'type' => 'person', 'givenName' => ['en' => 'New'], 'familyName' => ['en' => 'Person'], 'email' => 'new@example.org', 'country' => 'CZ', 'roleIds' => ['{contributorRole}'],
            ]],
            'begin another version' => ['POST', 'publications/{publication}/versions', 'editor manager admin managerWhoWrote managerWhoReviews', ['versionStage' => 'versionOfRecord', 'isMinor' => false]],
            'decide' => ['POST', 'decisions', 'editor manager admin', ['decision' => 'accept']],
            'recommend a decision' => ['POST', 'decisions', 'adviser', ['decision' => 'recommendAccept', 'letters' => ['editors' => $letter]]],
            'bring in an editor' => ['POST', 'participants', self::EDITORS.' managerWhoWrote managerWhoReviews', ['userGroupId' => '{editors}', 'userId' => '{unassignedEditor}']],
            'ask for a review' => ['POST', 'reviewAssignments', self::EDITORS.' funding', ['reviewRoundId' => '{round}', 'reviewerId' => '{idleReviewer}']],
            'cancel a review' => ['POST', 'reviewAssignments/{unfinishedReview}/cancel', self::EDITORS.' funding', ['notify' => false]],
            'correct a review' => ['PATCH', 'reviewAssignments/{review}/review', self::EDITORS, ['commentForAuthor' => '<p>Milder</p>', 'commentForEditor' => null, 'recommendationId' => '{recommendation}']],
            'add a file to the submission' => ['POST', 'files', self::EDITORS.' funding managerWhoWrote', ['uploadId' => '{upload}', 'fileStage' => 'submission', 'genreId' => '{genre}']],
            'add a copyedited file' => ['POST', 'files', self::EDITORS.' copyeditor managerWhoWrote', ['uploadId' => '{upload}', 'fileStage' => 'copyedited', 'genreId' => '{genre}']],
            'add a file to the own review' => ['POST', 'files', 'anonymousReviewer openReviewer managerWhoReviews '.self::EDITORS.' funding', [
                'uploadId' => '{upload}', 'fileStage' => 'reviewAttachment', 'genreId' => '{genre}', 'reviewAssignmentId' => '{ownReview}',
            ]],
            'add a file to the review of the anonymous reviewer' => ['POST', 'files', self::EDITORS.' funding anonymousReviewer', ['uploadId' => '{upload}', 'fileStage' => 'reviewAttachment', 'genreId' => '{genre}', 'reviewAssignmentId' => '{unfinishedReview}']],
            'rename a file for the reviewers' => ['PATCH', 'files/{fileForReview}', self::EDITORS.' funding managerWhoWrote', ['name' => ['en' => 'Article.pdf']]],
            'add a file to the library' => ['POST', 'libraryFiles', self::TEAM.' '.self::AUTHORS, ['uploadId' => '{upload}', 'type' => 'permission', 'name' => ['en' => 'Permission']]],
            'write a note for the editors' => ['POST', 'notes', self::EDITORS.' managerWhoWrote', ['text' => 'Slow']],
            'answer in a discussion' => ['POST', 'tasks/{discussion}/messages', 'author editor', ['text' => '<p>Yes</p>']],
            'delete it' => ['DELETE', '', 'manager admin managerWhoWrote managerWhoReviews', []],
        ];
    }

    #[DataProvider('names')]
    public function test_in_review(string $rows): void
    {
        $this->prepare();

        foreach (self::$rows() as $what => [$method, $path, $whoMay]) {
            $this->assertOnly($whoMay, $what, fn (string $who) => $this->json($method, $this->to($this->fill($path, $who)), $this->fill(self::$rows()[$what][3] ?? [], $who)));
        }
    }

    /** @return array<string, array{string}> */
    public static function names(): array
    {
        return ['reading' => ['reading'], 'writing' => ['writing']];
    }

    public function test_the_article_on_the_site(): void
    {
        $this->prepare();
        // Everybody who works for the journal, assigned or not, but nobody who reviews it without knowing the authors.
        $staff = self::TEAM.' unassignedEditor subscriptionManager '.self::AUTHORS;
        $page = fn () => $this->get("/moss/en/article/view/{$this->submission->id}/version/{$this->ids['publication']}");
        $this->assertOnly($staff, 'preview before it is published', $page);

        // Now everybody knows who wrote it.
        $this->keepFrom($this->reviewer);
        $this->submission->currentPublication->forceFill(['status' => PublicationStatus::Published, 'date_published' => now()->subDay()])->save();
        $this->submission->update(['status' => SubmissionStatus::Published, 'stage_id' => WorkflowStage::Done]);
        $this->assertOnly(implode(' ', array_keys($this->people)), 'read it', $page);
        // Authors ask the editors to change what readers have. Those who helped may, if they could while they worked on it.
        $this->assertOnly('editor adviser manager admin managerWhoWrote', 'change it', fn () => $this->patchJson($this->toPublication(), ['pages' => '3-4']));

        $id = $this->as($this->editor)->postJson($this->toPublication('versions'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertCreated()->json('data.id');
        $this->assertOnly($staff, 'preview the next version', fn () => $this->get("/moss/en/article/view/{$this->submission->id}/version/$id"));
    }

    /** @param callable(string): TestResponse $try */
    private function assertOnly(string $whoMay, string $what, callable $try): void
    {
        $whoMay = explode(' ', $whoMay);
        $this->assertSame([], array_diff($whoMay, array_keys($this->people)));
        $answers = [];

        foreach ($this->people as $who => $person) {
            $person === null ? $this->asGuest() : $this->as($person);
            $this->app['db']->beginTransaction();
            $status = $try($who)->getStatusCode();
            $this->app['db']->rollBack();
            $answers[$who] = match (true) {
                $status < 300 => 'may',
                in_array($status, [401, 403, 404], true) => 'may not',
                default => $status,
            };
        }

        $this->assertSame(array_map(fn (string $who) => in_array($who, $whoMay, true) ? 'may' : 'may not', array_combine(array_keys($answers), array_keys($answers))), $answers, $what);
    }

    /** Puts the ids in the place of what stands in braces. */
    private function fill(mixed $in, string $who): mixed
    {
        $ids = [...$this->ids, 'ownReview' => $this->ids["review of $who"] ?? $this->ids['unfinishedReview'], 'upload' => $this->ids["upload of $who"] ?? 1];

        return match (true) {
            is_array($in) => array_map(fn (mixed $value) => $this->fill($value, $who), $in),
            is_string($in) => $ids[trim($in, '{}')] ?? preg_replace_callback('/{(\w+)}/', fn (array $found) => (string) $ids[$found[1]], $in),
            default => $in,
        };
    }

    /** An article in review, and everybody who has or had to do with it or with the journal. */
    private function prepare(): void
    {
        foreach ([
            'guest' => null, 'author' => $this->author, 'editor' => $this->editor, 'manager' => $this->manager, 'blindReviewer' => $this->reviewer,
            'coAuthor' => 'author', 'otherAuthor' => 'author', 'reader' => 'reader', 'copyeditor' => 'copyeditor', 'funding' => 'funding',
            'adviser' => 'sectionEditor', 'unassignedEditor' => 'sectionEditor', 'formerEditor' => 'sectionEditor',
            'managerWhoWrote' => 'manager', 'managerWhoReviews' => 'manager', 'subscriptionManager' => 'subscriptionManager',
            'invitedReviewer' => 'externalReviewer', 'anonymousReviewer' => 'externalReviewer', 'openReviewer' => 'externalReviewer',
            'declinedReviewer' => 'externalReviewer', 'cancelledReviewer' => 'externalReviewer', 'idleReviewer' => 'externalReviewer',
        ] as $who => $role) {
            $this->people[$who] = is_string($role) ? $this->person('Pat', ucfirst($who), "default.groups.name.$role") : $role;
        }

        $this->people['admin'] = $this->userWithRole(Role::SiteAdmin, null);
        $this->people['managerElsewhere'] = $this->userWithRole(Role::Manager, Journal::factory()->create());
        $this->assertSame([], array_diff(explode(' ', self::STRANGERS), array_keys($this->people)));

        $this->submit();
        $this->join('coAuthor', 'author');
        $this->join('managerWhoWrote', 'author');
        $this->join('adviser', 'sectionEditor', ['recommend_only' => true]);
        $this->join('formerEditor', 'sectionEditor');
        $this->join('copyeditor', 'copyeditor', ['can_change_metadata' => false]);
        $this->join('funding', 'funding', ['can_change_metadata' => false]);
        $this->as($this->editor)->decide(DecisionType::SendToReview)->assertCreated();
        $this->people['managerWhoReviews']->memberships()->create(['user_group_id' => $this->group('default.groups.name.externalReviewer')->id, 'date_start' => now()]);

        foreach (['blindReviewer', 'invitedReviewer', 'declinedReviewer', 'cancelledReviewer', 'managerWhoReviews'] as $who) {
            $this->ids["review of $who"] = $this->as($this->editor)->ask($this->people[$who])->id;
        }

        $this->ids['review of anonymousReviewer'] = $this->ask($this->people['anonymousReviewer'], 'anonymous')->id;
        $this->ids['review of openReviewer'] = $this->ask($this->people['openReviewer'], 'open')->id;
        $this->review(ReviewAssignment::findOrFail($this->ids['review of blindReviewer']), attachment: 'Report.pdf');

        foreach (['anonymousReviewer', 'openReviewer', 'managerWhoReviews', 'cancelledReviewer'] as $who) {
            $this->as($this->people[$who])->postJson($this->url("me/reviewAssignments/{$this->ids["review of $who"]}/accept"), ['privacyConsent' => true, 'competingInterests' => null])->assertOk();
        }

        $this->as($this->people['declinedReviewer'])->postJson($this->url("me/reviewAssignments/{$this->ids['review of declinedReviewer']}/decline"), ['privacyConsent' => true, 'message' => ['subject' => 'No', 'body' => '<p>No</p>']])->assertOk();
        $this->as($this->editor)->postJson($this->to("reviewAssignments/{$this->ids['review of cancelledReviewer']}/cancel"), ['notify' => false])->assertOk();
        $this->people['formerEditor']->memberships()->update(['date_end' => now()->subDay()]);

        foreach (array_filter($this->people) as $who => $person) {
            $this->as($person);

            if ($who !== 'managerElsewhere') {
                $this->ids["upload of $who"] = $this->upload("File of $who.pdf");
            }
        }

        $this->collect();
    }

    private function collect(): void
    {
        $file = fn (string $stage) => SubmissionFile::query()->whereBelongsTo($this->submission)->where('file_stage', constant("Pkp\Core\Enums\FileStage::$stage"))->orderBy('submission_file_id')->firstOrFail();
        $forReview = $file('ReviewFile');
        $this->as($this->editor)->postJson($this->to("files/$forReview->id/revisions"), ['uploadId' => $this->upload('Without names.pdf')])->assertOk();
        app(AccessResolver::class)->forget();
        $this->submission->refresh();

        $this->ids += [
            'publication' => $this->submission->current_publication_id,
            'round' => $this->submission->reviewRounds()->sole()->id,
            'review' => $this->ids['review of blindReviewer'],
            'unfinishedReview' => $this->ids['review of anonymousReviewer'],
            'manuscript' => $file('Submission')->id,
            'fileForReview' => $forReview->id,
            'revision' => $forReview->revisions()->reorder('revision_id')->firstOrFail()->id,
            'report' => $file('ReviewAttachment')->id,
            'discussion' => app(CreateTask::class)->handle($this->submission, WorkflowStage::Review, new TaskInput(title: 'Figures', text: '<p>Where?</p>', participantIds: [$this->author->id, $this->editor->id]), $this->editor)->id,
            'genre' => $this->journal->genres()->where('dependent', 0)->firstOrFail()->id,
            'contributorRole' => $this->journal->contributorRoles()->firstOrFail()->id,
            'recommendation' => $this->journal->reviewerRecommendations()->firstOrFail()->id,
            'editors' => $this->group('default.groups.name.sectionEditor')->id,
            'unassignedEditor' => $this->people['unassignedEditor']->id,
            'idleReviewer' => $this->people['idleReviewer']->id,
        ];
    }

    /** @param array<string, mixed> $details */
    private function join(string $who, string $role, array $details = []): void
    {
        $group = $this->group("default.groups.name.$role");
        $this->people[$who]->memberships()->firstOrCreate(['user_group_id' => $group->id], ['date_start' => now()]);
        StageAssignment::create(['submission_id' => $this->submission->id, 'user_id' => $this->people[$who]->id, 'user_group_id' => $group->id, 'date_assigned' => now(), 'can_change_metadata' => $role !== 'author', ...$details]);
    }
}
