<?php

namespace Tests\Feature\Access;

use App\Enums\PressDecision;
use App\Models\Representative;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Models\ReviewRoundAuthorResponse;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Testing\ChecksSubmissionAccess;
use Tests\TestCase;

/** Tries every address below a book in the internal review as each of its people, and as people who have nothing to do with it. */
final class SubmissionAccessTest extends TestCase
{
    use ChecksSubmissionAccess;

    private const array CHANGES = ['POST', 'PUT', 'PATCH', 'DELETE'];

    private User $reviewer;

    private User $assistant;

    private ReviewAssignment $review;

    /** What no answer may contain. */
    private ?string $secret = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reviewer = $this->person('Rosamira', 'Quillfeather', 'internalReviewer');
        $this->assistant = $this->person('Fay', 'Funding', 'funding');
        $this->addParticipant($this->assistant, 'funding');

        $this->as($this->editor)->addFile('submission', 'Manuscript.pdf');
        $this->decide(PressDecision::SendToInternalReview)->assertCreated();
        $this->review = $this->ask($this->reviewer);
        $this->review($this->review);

        $format = $this->addFormat('PDF');
        $fileOfFormat = SubmissionFile::factory()->inStage(FileStage::Galley)->create(['submission_id' => $this->submission->id, 'assoc_type' => $format->getMorphClass(), 'assoc_id' => $format->id]);
        $agent = Representative::create(['submission_id' => $this->submission->id, 'role' => '08', 'name' => 'Agents of Vancouver', 'is_supplier' => false]);
        $response = ReviewRoundAuthorResponse::factory()->create(['review_round_id' => $this->review->review_round_id, 'user_id' => $this->author->id]);
        $parts = $this->partsOf($this->submission, $this->editor);
        $this->ids = [
            ...$parts,
            'file' => [...$parts['file'], $fileOfFormat->id],
            'chapter' => [$this->addChapter('Mosses')->id],
            'publicationFormat' => [$format->id],
            'part' => ['markets'],
            'entry' => [$format->markets()->create(['countries_included' => ['CA'], 'market_date_role' => '01', 'market_date_format' => '05', 'market_date' => '2027', 'price' => '10'])->id],
            'representative' => [$agent->id],
            'reviewRound' => [$this->review->review_round_id],
            'authorResponse' => [$response->getKey()],
            'reviewAssignment' => [$this->review->id],
            'comment' => $this->review->comments()->pluck('comment_id')->all(),
            'reviewerSuggestion' => [ReviewerSuggestion::factory()->create(['submission_id' => $this->submission->id])->getKey()],
            'type' => ['sendToReview', 'requestRevisionsInternal'],
            'action' => ['remind', 'thank', 'message'],
        ];
    }

    public function test_what_each_of_them_can_read(): void
    {
        $this->assertCannot([], $this->manager, 'GET');
        $this->assertCannot([], $this->editor, 'GET');
        // An assistant takes part in the review, but is not in the discussion.
        $this->assertCannot([
            'activity.changes', 'activity.email', 'activity.index', 'nextVersions', 'notes.index', 'participantCandidates', 'possibleDecisions.show',
            'publications.publicationFormats.product.show', 'publications.publishing', 'reviewRounds.authorResponse.letter', 'reviewerCandidates.usernameSuggestion', 'tasks.activity',
            'tasks.show', 'wizard',
        ], $this->assistant, 'GET');
        $this->assertCanOnly([
            'show', 'wizard', 'decisions.index', 'files.archive', 'files.content', 'files.index', 'files.show', 'funders.index', 'funders.show', 'letters', 'libraryFiles.content',
            'libraryFiles.index', 'libraryFiles.show', 'possibleDecisions.index', 'publications.chapters.index', 'publications.chapters.show', 'publications.citations.index',
            'publications.citations.show', 'publications.contributors.index', 'publications.contributors.show', 'publications.dataCitations.index', 'publications.dataCitations.show',
            'publications.publicationFormats.index', 'publications.publicationFormats.show', 'publications.show', 'reviewRounds.authorResponse.show', 'reviewRounds.index',
            'reviewRounds.show', 'reviewerSuggestions.index', 'reviewerSuggestions.show', 'reviews.index', 'taskCandidates', 'taskTemplates', 'tasks.index',
        ], $this->author, 'GET');
        // Without the chapters, which name their authors.
        $this->assertCanOnly([
            'show', 'files.archive', 'files.index', 'letters', 'publications.citations.index', 'publications.citations.show', 'publications.show', 'taskCandidates', 'taskTemplates',
            'tasks.index',
        ], $this->reviewer, 'GET');
    }

    public function test_what_each_of_them_can_do(): void
    {
        $this->assertCannot(['reviewRounds.authorResponse.store', 'tasks.messages.destroy', 'tasks.messages.store'], $this->manager, ...self::CHANGES);
        $this->assertCannot(['destroy', 'publications.destroy', 'reviewRounds.authorResponse.store', 'tasks.messages.destroy'], $this->editor, ...self::CHANGES);
        // The assistant can organise the review and say who sells the book, but changes neither reviews nor the book.
        $this->assertCannot([
            'book', 'decisions.store', 'destroy', 'files.notes.destroy', 'funders.destroy', 'funders.order', 'funders.store', 'funders.update', 'language', 'notes.destroy', 'notes.store',
            'participants.destroy', 'participants.store', 'participants.update', 'publications.chapters.destroy', 'publications.chapters.order', 'publications.chapters.store',
            'publications.chapters.update', 'publications.citations.append', 'publications.citations.destroy', 'publications.citations.order', 'publications.citations.replace',
            'publications.citations.reprocess', 'publications.citations.reprocessAll', 'publications.citations.update', 'publications.contributors.destroy',
            'publications.contributors.orcid.deposit', 'publications.contributors.orcid.destroy', 'publications.contributors.orcid.request', 'publications.contributors.order',
            'publications.contributors.store', 'publications.contributors.update', 'publications.dataCitations.destroy', 'publications.dataCitations.order',
            'publications.dataCitations.store', 'publications.dataCitations.update', 'publications.destroy', 'publications.publicationFormats.destroy',
            'publications.publicationFormats.order', 'publications.publicationFormats.product.parts.destroy', 'publications.publicationFormats.product.parts.store',
            'publications.publicationFormats.product.parts.update', 'publications.publicationFormats.product.update', 'publications.publicationFormats.store',
            'publications.publicationFormats.terms', 'publications.publicationFormats.update', 'publications.publish', 'publications.unpublish', 'publications.update',
            'publications.version', 'publications.versions.store', 'reviewAssignments.respond', 'reviewAssignments.review.update', 'reviewRounds.authorResponse.confirm',
            'reviewRounds.authorResponse.destroy', 'reviewRounds.authorResponse.request', 'reviewRounds.authorResponse.revertConfirmation', 'reviewRounds.authorResponse.store',
            'reviewRounds.authorResponse.update', 'reviewerCandidates.store', 'reviewerSuggestions.destroy', 'reviewerSuggestions.store', 'reviewerSuggestions.update', 'saveForLater',
            'submit', 'tasks.close', 'tasks.destroy', 'tasks.messages.destroy', 'tasks.messages.store', 'tasks.reopen', 'tasks.start', 'tasks.update', 'update',
        ], $this->assistant, ...self::CHANGES);
        $this->assertCanOnly([
            'files.store', 'libraryFiles.store', 'reviewRounds.authorResponse.store', 'reviewerSuggestions.destroy', 'reviewerSuggestions.store', 'reviewerSuggestions.update',
            'saveForLater', 'submit', 'tasks.store',
        ], $this->author, ...self::CHANGES);
        $this->assertCanOnly(['files.store', 'tasks.store'], $this->reviewer, ...self::CHANGES);
    }

    public function test_the_reviewer_does_not_learn_who_wrote_it_nor_the_author_who_reviews(): void
    {
        $this->publication()->contributors()->firstOrFail()->update(['family_name' => ['en' => 'Vexley']]);

        foreach ([[$this->reviewer, 'Vexley'], [$this->author, 'Quillfeather']] as [$person, $secret]) {
            $this->secret = $secret;
            $this->as($person)->try(['GET'], all: true);
        }
    }

    public function test_others_can_neither_read_nor_do_anything(): void
    {
        foreach (['sectionEditor', 'author', 'internalReviewer', 'marketing'] as $group) {
            $this->assertCanOnly([], $this->person('Olga', "Elsewhere $group", $group), 'GET', ...self::CHANGES);
        }

        $other = Press::factory()->create(['path' => 'alps', 'enabled' => true]);
        $this->assertCanOnly([], $this->userWithRole(Role::Manager, $other), 'GET', ...self::CHANGES);
        $this->guest();
        $this->assertSame([], $this->try(['GET', ...self::CHANGES]));
    }

    public function test_what_it_has_is_nowhere_else(): void
    {
        $other = Press::factory()->create(['path' => 'alps', 'enabled' => true]);
        $this->giveRole($this->manager, Role::Manager, $other, ['permit_settings' => true]);
        $book = Submission::factory()->create(['context_id' => $this->press->id]);
        $version = Publication::factory()->create(['submission_id' => $this->submission->id]);

        $this->assertNothingIsAt(['context' => $other->path], $this->manager);
        $this->assertNothingIsAt(['submission' => $book->id], $this->manager);
        $this->assertNothingIsAt(['submission' => $book->id, 'publication' => $book->current_publication_id], $this->manager);
        $this->assertNothingIsAt(['publication' => $version->id], $this->manager);
    }

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        $this->secret && $this->assertStringNotContainsStringIgnoringCase($this->secret, $response->headers.$response->baseResponse->getContent(), "$method $uri");

        return $response;
    }
}
