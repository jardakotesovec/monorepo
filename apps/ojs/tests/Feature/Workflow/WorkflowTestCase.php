<?php

namespace Tests\Feature\Workflow;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Actions\Contexts\CreateContext;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Installation\EmailTexts;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Tests\ReadsSentMail;
use Tests\RefreshDatabase;
use Tests\TestCase;

/**
 * A journal as it is after the installation, and its people. Everything they do
 * goes through the API, as it would in a browser or a script.
 *
 * Every answer and every email that somebody gets is searched for what this
 * person must not know, see keepFrom().
 */
abstract class WorkflowTestCase extends TestCase
{
    use ReadsSentMail, RefreshDatabase;

    protected Journal $journal;

    protected User $manager;

    protected User $editor;

    protected User $author;

    protected User $reviewer;

    protected Submission $submission;

    private ?User $actor = null;

    /** @var array<int, list<string>> by user id */
    private array $secrets = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->createSite();
        app(EmailTexts::class)->install(['en']);
        $this->journal = app(CreateContext::class)->handle([
            'path' => 'moss', 'name' => ['en' => 'Journal of Moss'], 'acronym' => ['en' => 'JM'],
            'contact_name' => 'Office', 'contact_email' => 'office@example.org',
            'enable_dois' => true, 'doi_prefix' => '10.1234', 'enabled_doi_types' => ['publication'],
        ], null)->fresh();

        $this->manager = $this->person('Magda', 'Overseer', 'default.groups.name.manager');
        $this->editor = $this->person('Edgar', 'Deskman', 'default.groups.name.sectionEditor');
        $this->author = $this->person('Ambrosius', 'Vexley', 'default.groups.name.author');
        $this->reviewer = $this->person('Rosamira', 'Quillfeather', 'default.groups.name.externalReviewer');
        $this->keepFrom($this->author, 'Quillfeather', 'Rosamira');
        $this->keepFrom($this->reviewer, 'Vexley', 'Ambrosius');
        $this->journal->sections()->sole()->automaticAssignments()->create([
            'context_id' => $this->journal->id, 'user_id' => $this->editor->id, 'user_group_id' => $this->group('default.groups.name.sectionEditor')->id,
        ]);
    }

    protected function person(string $givenName, string $familyName, string $group): User
    {
        $user = User::factory()->create([
            'username' => strtolower($familyName), 'email' => strtolower($familyName).'@example.org',
            'given_name' => ['en' => $givenName], 'family_name' => ['en' => $familyName], 'affiliation' => ['en' => "University of $familyName"],
        ])->fresh();
        $user->memberships()->create(['user_group_id' => $this->group($group)->id, 'date_start' => now()]);

        return $user;
    }

    protected function group(string $key): UserGroup
    {
        return $this->journal->userGroups()->get()->firstWhere('name_locale_key', $key);
    }

    /** Whatever this person gets to see from now on does not contain these words. */
    protected function keepFrom(User $user, string ...$secrets): void
    {
        $this->secrets[$user->id] = $secrets;
    }

    protected function as(User $user): static
    {
        $this->actor = $user;
        Sanctum::actingAs($user, ['*']);

        return $this;
    }

    protected function asGuest(): static
    {
        $this->actor = null;
        $this->app['auth']->forgetGuards();

        return $this;
    }

    /** Every request begins anew, as on a server. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->forgetScopedInstances();
        $this->actor && Sanctum::actingAs($this->actor->fresh(), ['*']);
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);

        foreach ($this->secrets[$this->actor?->id] ?? [] as $secret) {
            $this->assertStringNotContainsStringIgnoringCase($secret, $response->baseResponse->getContent() ?: '', "$method $uri tells {$this->actor->name()} what they must not know.");
            $this->assertStringNotContainsStringIgnoringCase($secret, (string) $response->headers, "$method $uri tells {$this->actor->name()} what they must not know.");
        }

        return $response;
    }

    protected function tearDown(): void
    {
        foreach ($this->secrets as $userId => $secrets) {
            foreach ($this->sentMail(User::query()->findOrFail($userId)->email) as $email) {
                foreach ($secrets as $secret) {
                    $this->assertStringNotContainsStringIgnoringCase($secret, $email->getSubject().$email->getHtmlBody().$email->getHeaders()->toString().implode($this->attachmentsOf($email)));
                }
            }
        }

        parent::tearDown();
    }

    /** In the journal. */
    protected function url(string $path = ''): string
    {
        return "/api/v2/journals/moss/$path";
    }

    /** In the submission. */
    protected function to(string $path = ''): string
    {
        return rtrim($this->url("submissions/{$this->submission->id}/$path"), '/');
    }

    protected function upload(string $name, string $content = 'Text about moss'): int
    {
        return $this->post($this->url('uploads'), ['file' => UploadedFile::fake()->createWithContent($name, $content)], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');
    }

    /** @param array<string, mixed> $details */
    protected function addFile(string $stage, string $name, array $details = []): int
    {
        return $this->postJson($this->to('files'), ['uploadId' => $this->upload($name), 'fileStage' => $stage, 'genreId' => $this->journal->genres()->orderBy('genre_id')->first()->id, ...$details])
            ->assertCreated()->json('data.id');
    }

    /** The author writes and submits an article. */
    protected function submit(): Submission
    {
        $this->as($this->author);
        $options = $this->getJson($this->url('submissionOptions'))->assertOk()->assertJsonPath('data.canStart', true);
        $id = $this->postJson($this->url('submissions'), [
            'locale' => $options->json('data.locales.0'), 'sectionId' => $options->json('data.sections.0.id'),
            'title' => ['en' => 'On moss'], 'submissionRequirements' => true, 'privacyConsent' => true,
        ])->assertCreated()->json('data.id');
        $this->submission = Submission::findOrFail($id);

        $problems = $this->getJson($this->to('wizard'))->assertOk()->assertJsonPath('data.canSubmit', false)->json('data.problems.*.property');
        $this->assertContains('files', $problems);
        $this->assertContains('abstract', $problems);
        $this->addFile('submission', 'Vexley manuscript.pdf');
        $this->addFile('submission', 'Vexley figures.pdf');
        $this->patchJson($this->toPublication(), ['abstract' => ['en' => '<p>Moss is green.</p>'], 'keywords' => ['en' => [['name' => 'bryophytes']]]])->assertOk();
        $this->getJson($this->to('wizard'))->assertOk()->assertJsonPath('data.problems', [])->assertJsonPath('data.canSubmit', true);
        $this->postJson($this->to('submit'))->assertOk()->assertJsonPath('data.isDraft', false)->assertJsonPath('data.stage', 'submission');

        return $this->submission->refresh();
    }

    protected function toPublication(string $path = ''): string
    {
        return rtrim($this->to("publications/{$this->submission->refresh()->current_publication_id}/$path"), '/');
    }

    /**
     * The editor decides with the letters and files that the API proposes.
     *
     * @param  array<string, mixed>  $data
     */
    protected function decide(DecisionType $type, array $data = []): TestResponse
    {
        $steps = $this->getJson($this->to('possibleDecisions/'.lcfirst($type->name)))->assertOk();
        $letters = array_map(fn (array $letter) => [
            'subject' => $letter['templates'][0]['subject']['en'], 'body' => $letter['templates'][0]['body']['en'],
        ], array_filter($steps->json('data.letters')));
        $files = collect($steps->json('data.files.lists'))->where('isSelected', true)->flatMap(fn (array $list) => array_column($list['files'], 'id'))->all();

        return $this->postJson($this->to('decisions'), array_filter([
            'decision' => lcfirst($type->name), 'reviewRoundId' => $steps->json('data.reviewRoundId'), 'letters' => $letters, 'fileIds' => $files, ...$data,
        ], fn (mixed $value) => $value !== null && $value !== []));
    }

    /** The editor asks somebody for a review with what the API proposes. */
    protected function ask(User $reviewer, string $method = 'doubleAnonymous'): ReviewAssignment
    {
        $roundId = collect($this->getJson($this->to('reviewRounds'))->assertOk()->json('data'))->firstWhere('isCurrent', true)['id'];
        $this->getJson($this->to("reviewerCandidates?reviewRoundId=$roundId&search={$reviewer->family_name->in('en')}"))->assertOk()->assertJsonPath('data.0.id', $reviewer->id);
        $this->getJson($this->to("reviewRounds/$roundId/newAssignment?reviewerId=$reviewer->id"))->assertOk();

        return ReviewAssignment::findOrFail($this->postJson($this->to('reviewAssignments'), [
            'reviewRoundId' => $roundId, 'reviewerId' => $reviewer->id, 'reviewMethod' => $method,
        ])->assertCreated()->json('data.id'));
    }

    /**
     * The reviewer accepts, writes and submits.
     *
     * @param  string|null  $attachment  the name of a file that goes with the review
     */
    protected function review(ReviewAssignment $review, string $comment = 'More about liverworts, please.', ?string $attachment = null): void
    {
        $url = $this->url("me/reviewAssignments/$review->id");
        $this->as($review->reviewer);
        $this->postJson("$url/accept", ['privacyConsent' => true, 'competingInterests' => null])->assertOk();

        if ($attachment !== null) {
            $this->addFile('reviewAttachment', $attachment, ['reviewAssignmentId' => $review->id]);
        }

        $this->patchJson("$url/draft", ['commentForAuthor' => "<p>$comment</p>", 'commentForEditor' => '<p>I know the lab.</p>'])->assertOk();
        $recommendation = $this->getJson($url)->assertOk()->json('data.recommendations.0.id');
        $this->postJson("$url/submit", ['recommendationId' => $recommendation])->assertOk();
    }
}
