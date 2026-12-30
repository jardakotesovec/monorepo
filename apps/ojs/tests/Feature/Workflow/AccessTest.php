<?php

namespace Tests\Feature\Workflow;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route as Routes;
use Illuminate\Support\Str;
use Pkp\Core\Actions\Tasks\CreateTask;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Models\ReviewRoundAuthorResponse;
use Pkp\Core\Models\SubmissionFileRevision;
use Pkp\Core\Models\User;
use Pkp\Core\Tasks\TaskInput;
use Pkp\Galleys\Galley;

/**
 * Tries every address below a submission in review as each of its people, and
 * as people who have nothing to do with it.
 */
final class AccessTest extends WorkflowTestCase
{
    private User $adviser;

    private User $assistant;

    private ReviewAssignment $review;

    /** @var array<string, list<int|string>> what can be in the place of a parameter */
    private array $ids;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adviser = $this->person('Rita', 'Adviser', 'default.groups.name.sectionEditor');
        $this->assistant = $this->person('Fay', 'Funding', 'default.groups.name.funding');

        $this->submit();
        $this->as($this->editor)->decide(DecisionType::SendToReview)->assertCreated();
        $this->postJson($this->to('participants'), ['userGroupId' => $this->group('default.groups.name.sectionEditor')->id, 'userId' => $this->adviser->id, 'recommendOnly' => true])->assertCreated();
        $this->postJson($this->to('participants'), ['userGroupId' => $this->group('default.groups.name.funding')->id, 'userId' => $this->assistant->id])->assertCreated();
        $this->review = $this->ask($this->reviewer);
        $this->review($this->review, attachment: 'Report by Quillfeather.pdf');
        $this->fill();
    }

    public function test_nobody_learns_what_is_anonymous(): void
    {
        foreach ([$this->author, $this->reviewer] as $person) {
            $this->as($person);

            foreach (['me/submissions', 'me/submissionViews', 'me/reviewAssignments', "me/reviewAssignments/{$this->review->id}", 'me/notifications', 'issues', 'search?query=moss', 'masthead'] as $path) {
                $this->assertLessThan(500, $this->getJson($this->url($path))->getStatusCode(), $path);
            }

            $this->try(['GET'], all: true);
        }
    }

    public function test_what_each_of_them_can_read(): void
    {
        $ofOthers = ['activity.changes', 'activity.email', 'activity.index', 'notes.index', 'possibleDecisions.show', 'participantCandidates', 'reviewerCandidates.usernameSuggestion', 'reviewRounds.authorResponse.letter', 'wizard'];
        $ofTheTeam = ['nextVersions', 'publications.publishing', 'publicationFee.show', 'tasks.activity', 'tasks.show'];

        $this->assertCannot([], $this->manager, 'GET');
        $this->assertCannot([], $this->editor, 'GET');
        $this->assertCannot($ofTheTeam, $this->adviser, 'GET');
        $this->assertCannot([...$ofTheTeam, ...$ofOthers], $this->assistant, 'GET');
        // The wizard tells an author only that it was submitted.
        $this->assertCanOnly([
            'show', 'wizard', 'decisions.index', 'files.archive', 'files.content', 'files.index', 'files.show',
            'funders.index', 'funders.show', 'letters', 'libraryFiles.content', 'libraryFiles.index', 'libraryFiles.show', 'possibleDecisions.index', 'publications.citations.index',
            'publications.citations.show', 'publications.contributors.index', 'publications.contributors.show', 'publications.dataCitations.index', 'publications.dataCitations.show',
            'publications.galleys.index', 'publications.galleys.show', 'publications.bodyText.show', 'publications.jats.show', 'publications.jats.xml', 'publications.show', 'reviewRounds.authorResponse.show', 'reviewRounds.index', 'reviewRounds.show',
            'reviewerSuggestions.index', 'reviewerSuggestions.show', 'reviews.index', 'taskCandidates', 'taskTemplates', 'tasks.index', 'tasks.show',
        ], $this->author, 'GET');
        $this->assertCanOnly([
            'show', 'files.archive', 'files.content', 'files.index', 'files.show', 'letters',
            'publications.citations.index', 'publications.citations.show', 'publications.show', 'taskCandidates', 'taskTemplates', 'tasks.index', 'tasks.show',
        ], $this->reviewer, 'GET');
    }

    public function test_what_each_of_them_can_do(): void
    {
        $methods = ['POST', 'PUT', 'PATCH', 'DELETE'];
        // Whoever takes part in a discussion writes in it, and only the author of an answer deletes it.
        $ofPublishing = ['destroy', 'publications.contributors.orcid.deposit', 'publications.destroy', 'publications.publish', 'publications.unpublish', 'publications.version', 'publications.versions.store'];
        $ofDiscussions = ['tasks.close', 'tasks.destroy', 'tasks.messages.destroy', 'tasks.messages.store', 'tasks.reopen', 'tasks.start', 'tasks.update'];
        $ofFees = ['publicationFee.request', 'publicationFee.update'];

        $this->assertCannot(['reviewRounds.authorResponse.store', 'tasks.messages.destroy', 'tasks.messages.store'], $this->manager, ...$methods);
        $this->assertCannot(['destroy', 'publications.destroy', 'reviewRounds.authorResponse.store', 'tasks.messages.destroy'], $this->editor, ...$methods);
        $this->assertCannot([...$ofPublishing, ...$ofDiscussions, ...$ofFees, 'reviewRounds.authorResponse.store'], $this->adviser, ...$methods);
        // The assistant can organise the review, as before, but changes neither reviews nor the article.
        $this->assertCannot([
            ...$ofPublishing, ...$ofDiscussions, ...$ofFees, 'files.notes.destroy', 'notes.destroy', 'notes.store', 'update', 'language', 'saveForLater', 'submit', 'decisions.store', 'participants.destroy', 'participants.store', 'participants.update',
            'funders.destroy', 'funders.order', 'funders.store', 'funders.update', 'publications.update',
            'publications.citations.append', 'publications.citations.destroy', 'publications.citations.order', 'publications.citations.replace', 'publications.citations.reprocess', 'publications.citations.reprocessAll', 'publications.citations.update',
            'publications.contributors.destroy', 'publications.contributors.orcid.destroy', 'publications.contributors.orcid.request', 'publications.contributors.order', 'publications.contributors.store', 'publications.contributors.update',
            'publications.dataCitations.destroy', 'publications.dataCitations.order', 'publications.dataCitations.store', 'publications.dataCitations.update',
            'publications.bodyText.destroy', 'publications.bodyText.galley', 'publications.bodyText.store', 'publications.galleys.destroy', 'publications.galleys.order', 'publications.galleys.store', 'publications.galleys.update', 'publications.jats.destroy', 'publications.jats.store',
            'reviewAssignments.respond', 'reviewAssignments.review.update', 'reviewerCandidates.store', 'reviewerSuggestions.destroy', 'reviewerSuggestions.store', 'reviewerSuggestions.update',
            'reviewRounds.authorResponse.confirm', 'reviewRounds.authorResponse.destroy', 'reviewRounds.authorResponse.request', 'reviewRounds.authorResponse.revertConfirmation',
            'reviewRounds.authorResponse.store', 'reviewRounds.authorResponse.update',
        ], $this->assistant, ...$methods);
        $this->assertCanOnly([
            'files.store', 'files.update', 'files.variant', 'libraryFiles.store', 'reviewRounds.authorResponse.store',
            'reviewerSuggestions.destroy', 'reviewerSuggestions.store', 'reviewerSuggestions.update', 'saveForLater', 'submit', 'tasks.messages.store', 'tasks.store',
        ], $this->author, ...$methods);
        $this->assertCanOnly(['files.store', 'tasks.messages.store', 'tasks.store'], $this->reviewer, ...$methods);
    }

    public function test_assistants_see_the_article_only_while_it_is_in_their_stage(): void
    {
        $copyeditor = $this->person('Cora', 'Copy', 'default.groups.name.copyeditor');
        $this->as($this->editor)->postJson($this->to('participants'), [
            'userGroupId' => $this->group('default.groups.name.copyeditor')->id, 'userId' => $copyeditor->id, 'canChangeMetadata' => true,
        ])->assertCreated();
        $answers = fn () => [
            $this->getJson($this->to())->assertOk()->json('data.can.viewDetails'),
            $this->getJson($this->toPublication('galleys'))->getStatusCode(),
            $this->patchJson($this->toPublication(), ['prefix' => ['en' => 'The']])->getStatusCode(),
        ];

        $this->as($copyeditor);
        $this->assertSame([false, 403, 403], $answers());
        $this->submission->update(['stage_id' => WorkflowStage::Copyediting]);
        $this->assertSame([true, 200, 200], $answers());
        $this->submission->update(['stage_id' => WorkflowStage::Production]);
        $this->assertSame([false, 403, 403], $answers());
        // In the end it is there for all who worked on it.
        $this->submission->update(['stage_id' => WorkflowStage::Done]);
        $this->assertSame([true, 200, 200], $answers());
    }

    public function test_others_can_neither_read_nor_do_anything(): void
    {
        $this->assertCanOnly([], $this->person('Olga', 'Elsewhere', 'default.groups.name.sectionEditor'), 'GET', 'POST', 'PUT', 'PATCH', 'DELETE');
        $this->assertCanOnly([], $this->person('Olaf', 'Another', 'default.groups.name.author'), 'GET', 'POST', 'PUT', 'PATCH', 'DELETE');
    }

    public function test_what_is_allowed_somewhere_is_not_allowed_everywhere(): void
    {
        $roundId = $this->ids['reviewRound'][0];
        $files = fn (string $stage, array $details = []) => $this->postJson($this->to('files'), [
            'uploadId' => $this->upload('Smuggled.pdf'), 'fileStage' => $stage, 'genreId' => $this->journal->genres()->orderBy('genre_id')->first()->id, ...$details,
        ])->getStatusCode();

        // The author adds nothing where the editors work, and no revisions before they are asked for.
        $this->as($this->author);
        foreach (['submission', 'copyeditingDraft', 'copyedited', 'productionReady'] as $stage) {
            $this->assertContains($files($stage), [403, 422], $stage);
        }
        $this->assertContains($files('reviewFile', ['reviewRoundId' => $roundId]), [403, 422]);
        $this->assertContains($files('reviewRevision', ['reviewRoundId' => $roundId]), [403, 409, 422]);
        $this->postJson($this->to('decisions'), ['decision' => 'accept', 'reviewRoundId' => $roundId])->assertForbidden();
        $this->patchJson($this->toPublication(), ['title' => ['en' => 'Changed']])->assertForbidden();

        // The reviewer has submitted the review.
        $this->as($this->reviewer);
        $this->assertContains($files('reviewAttachment', ['reviewAssignmentId' => $this->review->id]), [403, 409, 422]);
        $this->assertContains($files('reviewFile', ['reviewRoundId' => $roundId]), [403, 422]);
        $this->patchJson($this->url("me/reviewAssignments/{$this->review->id}/draft"), ['commentForAuthor' => '<p>Changed</p>'])->assertStatus(409);

        // The adviser recommends and leaves the decision to the editor.
        $this->as($this->adviser);
        $this->assertSame([], array_diff($this->getJson($this->to('possibleDecisions'))->assertOk()->json('data.*.type'), ['recommendAccept', 'recommendRevisions', 'recommendResubmission', 'recommendDecline']));
        foreach (['accept', 'decline', 'requestRevisions', 'cancelReviewRound'] as $decision) {
            $this->assertContains($this->postJson($this->to('decisions'), ['decision' => $decision, 'reviewRoundId' => $roundId])->getStatusCode(), [403, 422], $decision);
        }
        $own = $this->submission->stageAssignments()->where('user_id', $this->adviser->id)->sole();
        $this->patchJson($this->to("participants/$own->id"), ['recommendOnly' => false])->assertForbidden();
        $this->assertSame(1, (int) $own->refresh()->recommend_only);
        $this->decide(DecisionType::RecommendAccept)->assertCreated();
        $this->assertSame(WorkflowStage::Review, $this->submission->refresh()->stage_id);
        $this->assertNotEmpty($this->sentMail('deskman@example.org'));

        // It is not for the author.
        $this->as($this->author)->getJson($this->to('decisions'))->assertOk()->assertJsonPath('data.*.type', ['sendToReview']);
    }

    public function test_only_authors_follow_it_on_the_page_for_authors(): void
    {
        foreach ([[$this->author, true, false], [$this->reviewer, false, false], [$this->editor, false, true]] as [$person, $follows, $works]) {
            $this->as($person)->getJson($this->to())->assertOk()->assertJsonPath('data.can.follow', $follows)->assertJsonPath('data.can.viewWorkflow', $works);
        }
    }

    public function test_a_manager_who_wrote_the_article_is_an_author_like_others(): void
    {
        $this->author->memberships()->create(['user_group_id' => $this->group('default.groups.name.manager')->id, 'date_start' => now()]);
        $this->as($this->author);
        $this->postJson($this->to('decisions'), ['decision' => 'accept', 'reviewRoundId' => $this->ids['reviewRound'][0]])->assertForbidden();
        $this->getJson($this->to("reviewAssignments/{$this->review->id}/review"))->assertForbidden();
        $this->try(['GET'], all: true);
    }

    public function test_a_manager_who_reviews_anonymously_never_learns_who_wrote_it(): void
    {
        $this->reviewer->memberships()->create(['user_group_id' => $this->group('default.groups.name.manager')->id, 'date_start' => now()]);
        $this->as($this->reviewer);
        $this->assertSame(403, $this->postJson($this->to('decisions'), ['decision' => 'accept', 'reviewRoundId' => $this->ids['reviewRound'][0]])->getStatusCode());
        $this->getJson($this->to())->assertOk()->assertJsonPath('data.can.viewWorkflow', true);

        $this->try(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], all: true);
        $this->readLists();
    }

    public function test_the_lists_of_the_journal_tell_nobody_what_is_anonymous(): void
    {
        foreach ([$this->author, $this->reviewer] as $person) {
            $this->as($person)->readLists();
        }

        $this->author->memberships()->create(['user_group_id' => $this->group('default.groups.name.manager')->id, 'date_start' => now()]);
        $this->as($this->author)->readLists(['users', 'users/', 'emails', 'masthead']);
    }

    /**
     * Whatever can be read in the journal without naming one thing.
     *
     * @param  list<string>  $except  lists of the people of the journal
     */
    private function readLists(array $except = ['users', 'emails']): void
    {
        foreach (Routes::getRoutes()->getRoutes() as $route) {
            $path = Str::after($route->uri(), 'api/v2/journals/{context}/');

            if ($route->methods()[0] === 'GET' && $path !== $route->uri() && ! str_contains($path, '{') && ! in_array($path, $except, true)) {
                foreach (['', '?search=moss'] as $query) {
                    $this->assertLessThan(500, $this->getJson($this->url($path.$query))->getStatusCode(), $path);
                }
            }
        }
    }

    /**
     * Everything else gets at least as far as the check of what was sent.
     *
     * @param  list<string>  $routes
     */
    private function assertCannot(array $routes, User $user, string ...$methods): void
    {
        $this->assertEqualsCanonicalizing($routes, array_values(array_diff(array_map($this->nameOf(...), $this->routesWith($methods)), $this->as($user)->try($methods))), "What {$user->name()} cannot do");
    }

    /** @param list<string> $routes */
    private function assertCanOnly(array $routes, User $user, string ...$methods): void
    {
        $this->assertEqualsCanonicalizing($routes, $this->as($user)->try($methods), "What {$user->name()} can do");
    }

    /** One of everything that a submission can have. */
    private function fill(): void
    {
        $publication = $this->submission->refresh()->currentPublication;
        $create = fn (string $class, array $owner) => $class::factory()->create($owner)->id;
        $of = ['publication_id' => $publication->id];
        $this->author->update(['email' => 'vexley@example.org']);
        $tasks = collect([[$this->author, 'With the author'], [$this->reviewer, 'With the reviewer']])->map(fn (array $with) => app(CreateTask::class)->handle(
            $this->submission, WorkflowStage::Review, new TaskInput(title: $with[1], text: '<p>Hello</p>', participantIds: [$with[0]->id, $this->editor->id]), $this->editor,
        ));

        $this->as($this->editor)->postJson($this->to("reviewAssignments/{$this->review->id}/confirm"))->assertOk();
        $this->postJson($this->to('notes'), ['text' => 'Quite good'])->assertCreated();
        $this->postJson($this->to("files/{$this->submission->files()->min('submission_file_id')}/notes"), ['text' => 'Blurred'])->assertCreated();
        $round = $this->to('reviewRounds/'.$this->submission->reviewRounds()->sole()->id);
        $this->postJson("$round/authorResponse/request", ['message' => ['subject' => 'Your answer', 'body' => '<p>Please answer</p>']])->assertOk();
        $this->putJson($this->toPublication('bodyText'), ['locale' => 'en', 'document' => ['type' => 'doc']])->assertOk();
        $this->putJson($this->toPublication('jats'), ['uploadId' => $this->upload('article.xml', '<?xml version="1.0"?><article/>')])->assertSuccessful();
        $this->as($this->author);
        $this->postJson("$round/authorResponse", ['text' => ['en' => '<p>Thank you</p>'], 'contributorIds' => $publication->contributors()->pluck('author_id')->all()])->assertCreated();
        $libraryFile = $this->postJson($this->to('libraryFiles'), ['uploadId' => $this->upload('Contract.pdf'), 'type' => 'contract', 'name' => ['en' => 'Contract']])->assertCreated()->json('data.id');

        $this->ids = [
            'publication' => [$publication->id],
            'contributor' => $publication->contributors()->pluck('author_id')->all(),
            'citation' => [$create(Citation::class, $of)],
            'dataCitation' => [$create(DataCitation::class, $of)],
            'galley' => [$create(Galley::class, $of)],
            'funder' => [$create(Funder::class, ['submission_id' => $this->submission->id])],
            'reviewerSuggestion' => [$create(ReviewerSuggestion::class, ['submission_id' => $this->submission->id])],
            'libraryFile' => [$libraryFile],
            'revision' => SubmissionFileRevision::query()->pluck('revision_id')->all(),
            'reviewRound' => $this->submission->reviewRounds()->pluck('review_round_id')->all(),
            'authorResponse' => ReviewRoundAuthorResponse::query()->pluck('response_id')->all(),
            'reviewAssignment' => [$this->review->id],
            'comment' => $this->review->comments()->pluck('comment_id')->all(),
            'file' => $this->submission->files()->pluck('submission_file_id')->all(),
            'stageAssignment' => $this->submission->stageAssignments()->pluck('stage_assignment_id')->all(),
            'note' => Note::query()->pluck('note_id')->all(),
            'task' => $tasks->pluck('edit_task_id')->all(),
            'event' => $this->submission->eventLog()->pluck('log_id')->all(),
            'email' => $this->submission->emailLog()->pluck('log_id')->all(),
            'type' => ['accept', 'requestRevisions', 'recommendAccept'],
            'action' => ['remind', 'thank', 'message'],
        ];
    }

    /**
     * Makes every request, with one id after the other until one of them works.
     *
     * @param  list<string>  $methods
     * @param  bool  $all  goes on, to see all answers
     * @return list<string> names of the routes that worked
     */
    private function try(array $methods, bool $all = false): array
    {
        $open = [];

        foreach ($this->routesWith($methods) as $route) {
            foreach ($this->addressesOf($route) as $address) {
                DB::beginTransaction();
                $status = $this->json($route->methods()[0], $address)->getStatusCode();
                DB::rollBack();
                $this->assertLessThan(500, $status, "{$route->methods()[0]} $address");
                in_array($status, [401, 403, 404], true) || $open[$this->nameOf($route)] = true;

                if (isset($open[$this->nameOf($route)]) && ! $all) {
                    break;
                }
            }
        }

        return array_keys($open);
    }

    private function nameOf(Route $route): string
    {
        return Str::after($route->getName(), 'api.contexts.submissions.');
    }

    /**
     * @param  list<string>  $methods
     * @return list<Route>
     */
    private function routesWith(array $methods): array
    {
        return collect(Routes::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), 'api/v2/journals/{context}/submissions/{submission}') && in_array($route->methods()[0], $methods, true))
            ->values()->all();
    }

    /** @return list<string> */
    private function addressesOf(Route $route): array
    {
        $addresses = ['/'.strtr($route->uri(), ['{context}' => 'moss', '{submission}' => $this->submission->id])];

        foreach (array_diff($route->parameterNames(), ['context', 'submission']) as $name) {
            $ids = $this->ids[$name] ?? [1];
            $addresses = collect($addresses)->crossJoin($ids)->map(fn (array $pair) => str_replace('{'.$name.'}', (string) $pair[1], $pair[0]))->all();
        }

        return $addresses;
    }
}
