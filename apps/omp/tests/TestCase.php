<?php

namespace Tests;

use App\Enums\PressDecision;
use App\Models\Chapter;
use App\Models\PublicationFormat;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Actions\Contexts\CreateContext;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Installation\EmailTexts;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Testing\ReadsSentMail;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase as CoreTestCase;

/** A press as it is after the installation, and its people. What they do goes through the API, as it would in a browser. */
abstract class TestCase extends CoreTestCase
{
    use ReadsSentMail, RefreshDatabase;

    protected Press $press;

    protected User $manager;

    protected User $editor;

    protected User $author;

    protected Submission $submission;

    private ?User $actor = null;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->createSite();
        app(EmailTexts::class)->install(['en']);
        $this->press = app(CreateContext::class)->handle([
            'path' => 'moss', 'name' => ['en' => 'Moss Press'], 'acronym' => ['en' => 'MP'],
            'contact_name' => 'Office', 'contact_email' => 'office@example.org',
        ], null)->fresh();
        $this->manager = $this->person('Magda', 'Overseer', 'manager');
        $this->editor = $this->person('Edgar', 'Deskman', 'sectionEditor');
        $this->author = $this->person('Ambrose', 'Vexley', 'author');
        $this->submission = Submission::factory()->create(['context_id' => $this->press->id]);
        $this->submission->currentPublication()->first()->update(['title' => ['en' => 'On moss']]);
        $this->addParticipant($this->editor, 'sectionEditor');
        $this->addParticipant($this->author, 'author');
    }

    /** @param string $group the key in database/data/user_groups.php */
    protected function person(string $givenName, string $familyName, string $group): User
    {
        $user = User::factory()->create([
            'username' => strtolower($familyName), 'email' => strtolower($familyName).'@example.org',
            'given_name' => ['en' => $givenName], 'family_name' => ['en' => $familyName],
        ])->fresh();
        $user->memberships()->create(['user_group_id' => $this->group($group)->id, 'date_start' => now()]);

        return $user;
    }

    protected function group(string $key): UserGroup
    {
        return $this->press->userGroups()->get()->firstWhere('name_locale_key', "default.groups.name.$key");
    }

    protected function addParticipant(User $user, string $group): void
    {
        $this->submission->stageAssignments()->create([
            'user_id' => $user->id, 'user_group_id' => $this->group($group)->id, 'date_assigned' => now(),
            'can_change_metadata' => $this->group($group)->permit_metadata_edit,
        ]);
    }

    protected function as(User $user): static
    {
        $this->actor = $user;

        return $this;
    }

    protected function guest(): static
    {
        $this->actor = null;
        $this->app['auth']->forgetGuards();

        return $this;
    }

    /** Every request begins anew, as on a server. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->forgetScopedInstances();
        // A route keeps its controller, with the services of the last request.
        array_map(fn (Route $route) => $route->flushController(), Router::getRoutes()->getRoutes());
        $this->actor && Sanctum::actingAs($this->actor->fresh(), ['*']);

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    /** The address of the API in the press. */
    protected function url(string $path = ''): string
    {
        return "/api/v2/presses/moss/$path";
    }

    /** In the submission. */
    protected function to(string $path = ''): string
    {
        return rtrim($this->url("submissions/{$this->submission->id}/$path"), '/');
    }

    /** In the current version. */
    protected function toPublication(string $path = ''): string
    {
        return rtrim($this->to("publications/{$this->submission->refresh()->current_publication_id}/$path"), '/');
    }

    /** @param array<string, mixed> $details */
    protected function addFile(string $stage, string $name, array $details = []): int
    {
        $upload = $this->post($this->url('uploads'), ['file' => UploadedFile::fake()->createWithContent($name, "%PDF-1.4 $name")], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');

        return $this->postJson($this->to('files'), ['uploadId' => $upload, 'fileStage' => $stage, 'genreId' => $this->press->genres()->orderBy('genre_id')->first()->id, ...$details])
            ->assertCreated()->json('data.id');
    }

    /** The editor decides with the letters and files that the API proposes. */
    protected function decide(PressDecision|DecisionType $type): TestResponse
    {
        $steps = $this->getJson($this->to('possibleDecisions/'.lcfirst($type->name)))->assertOk();
        $letters = array_map(fn (array $letter) => [
            'subject' => $letter['templates'][0]['subject']['en'], 'body' => $letter['templates'][0]['body']['en'],
        ], array_filter($steps->json('data.letters')));
        $files = collect($steps->json('data.files.lists'))->where('isSelected', true)->flatMap(fn (array $list) => array_column($list['files'], 'id'))->all();

        return tap($this->postJson($this->to('decisions'), array_filter([
            'decision' => lcfirst($type->name), 'reviewRoundId' => $steps->json('data.reviewRoundId'), 'letters' => $letters, 'fileIds' => $files,
        ])), fn () => $this->submission->refresh());
    }

    /** @return array<string, mixed> the current one */
    protected function round(): array
    {
        return collect($this->getJson($this->to('reviewRounds'))->assertOk()->json('data'))->firstWhere('isCurrent', true);
    }

    /** The editor asks somebody for a review. */
    protected function ask(User $reviewer): ReviewAssignment
    {
        return ReviewAssignment::findOrFail($this->postJson($this->to('reviewAssignments'), [
            'reviewRoundId' => $this->round()['id'], 'reviewerId' => $reviewer->id, 'reviewMethod' => 'doubleAnonymous',
        ])->assertCreated()->json('data.id'));
    }

    /** The reviewer accepts, writes and submits. */
    protected function review(ReviewAssignment $review): void
    {
        $url = $this->url("me/reviewAssignments/$review->id");
        $this->as($review->reviewer);
        $this->postJson("$url/accept", ['privacyConsent' => true, 'competingInterests' => null])->assertOk();
        $this->patchJson("$url/draft", ['commentForAuthor' => '<p>More about liverworts, please.</p>'])->assertOk();
        $this->postJson("$url/submit", ['recommendationId' => $this->getJson($url)->json('data.recommendations.0.id')])->assertOk();
    }

    protected function publication(): Publication
    {
        return $this->submission->refresh()->currentPublication()->firstOrFail();
    }

    protected function addChapter(string $title, Contributor ...$authors): Chapter
    {
        $chapter = Chapter::create(['publication_id' => $this->publication()->id, 'title' => ['en' => $title], 'seq' => 1 + $this->publication()->chapters()->count()]);
        $chapter->setAuthors(array_map(fn (Contributor $author) => $author->id, $authors));

        return $chapter->fresh();
    }

    protected function addFormat(string $name, bool $isAvailable = true): PublicationFormat
    {
        return PublicationFormat::create([
            'publication_id' => $this->publication()->id, 'name' => ['en' => $name], 'physical_format' => false, 'entry_key' => PublicationFormat::DIGITAL,
            'is_available' => $isAvailable, 'is_approved' => $isAvailable, 'seq' => 1 + $this->publication()->representations()->count(),
        ])->fresh();
    }
}
