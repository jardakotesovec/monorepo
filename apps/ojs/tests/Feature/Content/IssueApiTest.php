<?php

namespace Tests\Feature\Content;

use App\Enums\IssueAccess;
use App\Enums\IssueAssignment;
use App\Enums\PublicationAccess;
use App\Mail\News\IssuePublished;
use App\Mail\Variables\IssueVariables;
use App\Models\Issue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;

final class IssueApiTest extends ContentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->url .= '/issues';
    }

    public function test_an_issue_is_created_and_shown(): void
    {
        $user = $this->actAs(Role::Manager);

        $id = $this->postJson($this->url, [
            'volume' => 4, 'showVolume' => true, 'number' => '2', 'showNumber' => true, 'title' => ['en' => 'Rivers'], 'showTitle' => true,
            'urlPath' => 'rivers', 'coverImage' => ['en' => ['uploadId' => $this->upload($user), 'altText' => 'A river']],
        ])->assertCreated()->json('data.id');

        $response = $this->getJson("$this->url/$id")->assertOk()->assertJson(['data' => [
            'identification' => 'Vol. 4 No. 2: Rivers',
            'isPublished' => false, 'isCurrent' => false, 'access' => 'open', 'articleCount' => 0,
            'can' => ['update' => true, 'publish' => true, 'unpublish' => false, 'makeCurrent' => false],
        ]]);
        $this->assertSame('A river', $response->json('data.coverImage.en.altText'));
        Storage::disk('public')->assertExists("journals/{$this->journal->id}/".basename($response->json('data.coverImage.en.url')));
    }

    public function test_an_issue_says_what_its_forms_need(): void
    {
        $this->actAs(Role::Manager);
        $issue = $this->issue();

        $this->getJson("$this->url/$issue->id")->assertOk()
            ->assertJsonPath('data.languages', $this->journal->submissionLocales())
            ->assertJsonPath('data.requirements', ['publisherId' => false, 'galleyPublisherId' => false, 'identifiers' => false])
            ->assertJsonPath('data.can.setAccess', false);

        $this->journal->update(['publishing_mode' => PublishingMode::Subscription, 'enable_publisher_id' => ['issue', 'issueGalley']]);

        $this->getJson("$this->url/$issue->id")->assertOk()
            ->assertJsonPath('data.requirements', ['publisherId' => true, 'galleyPublisherId' => true, 'identifiers' => false])
            ->assertJsonPath('data.can.setAccess', true);
    }

    public function test_a_new_issue_of_a_subscription_journal_is_for_subscribers(): void
    {
        $this->journal->update(['publishing_mode' => PublishingMode::Subscription]);
        $this->actAs(Role::Manager);

        $this->postJson($this->url, ['year' => 2026, 'showYear' => true])->assertCreated()->assertJsonPath('data.access', 'subscription');
    }

    public function test_the_cover_is_replaced_and_removed(): void
    {
        $user = $this->actAs(Role::Manager);
        $issue = $this->issue();
        $cover = fn (array $cover) => basename((string) $this->patchJson("$this->url/$issue->id", ['coverImage' => $cover])->assertOk()->json('data.coverImage.en.url'));

        $first = $cover(['en' => ['uploadId' => $this->upload($user)]]);
        $this->travel(1)->second();
        $second = $cover(['en' => ['uploadId' => $this->upload($user)]]);

        Storage::disk('public')->assertMissing("journals/{$this->journal->id}/$first");
        $this->assertSame($second, $cover(['en' => ['altText' => 'Sea']]));
        $this->assertSame('', $cover(['en' => null]));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_input_is_validated(): void
    {
        $this->actAs(Role::Manager);
        $this->issue(['url_path' => 'taken']);

        $this->postJson($this->url, ['volume' => 70000, 'urlPath' => 'taken', 'publicationDate' => 'soon', 'access' => 'free', 'coverImage' => ['en' => ['uploadId' => 99]]])
            ->assertJsonValidationErrors(['volume', 'publicationDate', 'access', 'coverImage.en.uploadId'])
            ->assertJsonPath('errors.urlPath', ['The URL path has already been used and can not be used again.']);
        $this->postJson($this->url, ['urlPath' => '123'])->assertJsonValidationErrors(['urlPath']);
        $this->postJson($this->url, ['volume' => 1])->assertJsonValidationErrors(['showVolume']);
        $this->postJson($this->url, ['showNumber' => true, 'showTitle' => true])->assertJsonValidationErrors(['number', 'title']);
    }

    public function test_the_time_of_publication_stays_when_the_day_does(): void
    {
        $this->actAs(Role::Manager);
        $issue = $this->issue(['published' => true, 'date_published' => '2026-02-03 10:11:12']);

        $this->patchJson("$this->url/$issue->id", ['publicationDate' => '2026-02-03'])->assertOk()->assertJsonPath('data.publicationDate', '2026-02-03');
        $this->assertSame('2026-02-03 10:11:12', $issue->refresh()->date_published->toDateTimeString());
        $this->patchJson("$this->url/$issue->id", ['publicationDate' => null])->assertJsonValidationErrors(['publicationDate']);
    }

    public function test_back_and_future_issues_are_listed_in_their_order(): void
    {
        $this->actAs(Role::Manager);
        $this->issue(['year' => 2030, 'volume' => 3, 'number' => '10']);
        $this->issue(['year' => 2030, 'volume' => 3, 'number' => '9']);
        $old = $this->issue(['published' => true, 'date_published' => '2020-01-01', 'volume' => 1]);
        $new = $this->issue(['published' => true, 'date_published' => '2021-01-01', 'volume' => 2]);
        Issue::factory()->create();

        $this->assertSame(['9', '10'], $this->getJson("$this->url?isPublished=0")->assertOk()->json('data.*.number'));
        $this->assertSame([$new->id, $old->id], $this->getJson("$this->url?isPublished=1")->json('data.*.id'));

        $this->journal->update(['current_issue_id' => $old->id]);
        $this->assertSame([$old->id, $new->id], $this->getJson("$this->url?isPublished=1")->json('data.*.id'));

        $this->putJson("$this->url/order", ['issueIds' => [$old->id, $new->id]])->assertNoContent();
        $this->getJson("$this->url?isPublished=1")->assertJsonPath('data.*.id', [$old->id, $new->id])->assertJsonPath('meta.hasCustomOrder', true)->assertJsonPath('meta.total', 2);

        $newest = $this->issue(['published' => true, 'date_published' => '2019-01-01', 'volume' => 3]);
        $this->assertSame([$newest->id, $old->id, $new->id], $this->getJson("$this->url?isPublished=1")->json('data.*.id'));

        $this->journal->update(['current_issue_id' => null]);
        $this->deleteJson("$this->url/order")->assertNoContent();
        $this->assertSame([$new->id, $old->id, $newest->id], $this->getJson("$this->url?isPublished=1")->json('data.*.id'));
        $this->putJson("$this->url/order", ['issueIds' => [Issue::factory()->published()->create()->id]])->assertConflict()->assertJsonPath('code', 'list_changed');
    }

    public function test_an_issue_is_found_by_its_identification(): void
    {
        $this->actAs(Role::Manager);
        $issue = $this->issue(['volume' => 7, 'number' => '3', 'year' => 2019, 'show_title' => true, 'title' => ['en' => 'Deep Rivers']]);
        $this->issue(['volume' => 8, 'number' => '4', 'year' => 2020]);

        foreach (['Vol. 7 No. 3 (2019)', 'rivers 2019', '7'] as $search) {
            $this->assertSame([$issue->id], $this->getJson("$this->url?".http_build_query(['search' => $search]))->json('data.*.id'), $search);
        }
    }

    public function test_publishing_puts_the_scheduled_articles_online(): void
    {
        $this->journal->update(['copyright_holder_type' => 'author']);
        $this->actAs(Role::Manager);
        $issue = $this->issue();
        $scheduled = $this->article($issue, PublicationStatus::Scheduled);
        $another = $this->article($issue, PublicationStatus::Scheduled);
        $draft = $this->article($issue, PublicationStatus::Queued);
        $declined = $this->article($issue, PublicationStatus::Scheduled);
        $declined->submission()->update(['status' => SubmissionStatus::Declined]);

        $this->postJson("$this->url/$issue->id/publish")->assertOk()->assertJson(['data' => ['isPublished' => true, 'isCurrent' => true, 'can' => ['publish' => false]]]);

        $issue->refresh();
        $this->assertNotNull($issue->date_published);
        $this->assertSame((string) $this->journal->name, (string) $issue->journal_name);
        $this->assertSame(PublicationStatus::Published, $scheduled->refresh()->status);
        $this->assertSame(PublicationStatus::Published, $another->refresh()->status);
        $this->assertSame(PublicationStatus::Queued, $draft->refresh()->status);
        $this->assertSame(PublicationStatus::Scheduled, $declined->refresh()->status);
        $this->postJson("$this->url/$issue->id/publish")->assertConflict()->assertJsonPath('code', 'issue_already_published');
    }

    public function test_an_issue_can_be_published_without_becoming_the_current_one(): void
    {
        $this->actAs(Role::Manager);
        $current = $this->issue(['published' => true, 'date_published' => now()]);
        $this->journal->update(['current_issue_id' => $current->id]);
        $issue = $this->issue();

        $this->postJson("$this->url/$issue->id/publish", ['makeCurrent' => false])->assertJsonPath('data.isCurrent', false);
        $this->postJson("$this->url/$issue->id/makeCurrent")->assertJsonPath('data.isCurrent', true);
        $this->postJson("$this->url/{$this->issue()->id}/makeCurrent")->assertConflict();
    }

    public function test_delayed_open_access_begins_when_the_issue_is_published(): void
    {
        $this->travelTo('2026-01-31 12:00');
        $this->journal->update(['publishing_mode' => PublishingMode::Subscription, 'delayed_open_access_duration' => 13]);
        $this->actAs(Role::Manager);
        $issue = $this->issue();

        $this->postJson("$this->url/$issue->id/publish")->assertOk();

        $this->assertSame(IssueAccess::Subscription, $issue->refresh()->access_status);
        $this->assertSame('2027-02-28', $issue->open_access_date->toDateString());
    }

    public function test_future_issues_are_for_the_editorial_team(): void
    {
        $future = $this->issue();
        $issue = $this->issue(['published' => true, 'date_published' => '2026-01-01']);

        foreach ([Role::Manager, Role::SectionEditor, Role::Assistant] as $role) {
            $this->actAs($role);
            $this->getJson("$this->url/$future->id/contents")->assertOk();
            $this->assertCount(2, $this->getJson($this->url)->assertOk()->json('data'));
        }

        foreach ([Role::SubscriptionManager, Role::Author, Role::Reviewer, Role::Reader] as $role) {
            $this->actAs($role);
            $this->getJson("$this->url/$future->id")->assertForbidden();
            $this->getJson("$this->url/$future->id/contents")->assertForbidden();
            $this->get("/{$this->journal->path}/en/issue/view/$future->id")->assertNotFound();
            $this->assertSame([$issue->id], $this->getJson("$this->url?isPublished=0")->assertOk()->json('data.*.id'));
        }
    }

    public function test_readers_are_told_only_if_the_editor_wants_it(): void
    {
        Mail::fake();
        $this->actAs(Role::Manager);
        $reader = $this->userWithRole(Role::Reader, $this->journal);
        $this->userWithRole(Role::Reader, null);

        $this->postJson("$this->url/{$this->issue()->id}/publish")->assertOk();
        Mail::assertNothingQueued();

        $issue = $this->issue();
        $this->postJson("$this->url/$issue->id/publish", ['notifyReaders' => true])->assertOk();
        Mail::assertQueued(IssuePublished::class, fn (IssuePublished $mail) => $mail->hasTo($reader->email));
        Mail::assertQueuedCount(2);
        $this->assertNotNull($issue->refresh()->date_notified);

        $this->journal->update(['publishing_mode' => PublishingMode::None]);
        $this->postJson("$this->url/{$this->issue()->id}/publish", ['notifyReaders' => true])->assertConflict();
    }

    public function test_the_email_has_the_table_of_contents_as_on_the_page(): void
    {
        $issue = $this->issue(['published' => true, 'doi_id' => Doi::factory()->for($this->journal)->create(['doi' => "10.1234/a&b'c"])->id]);
        [$articles, $reviews] = [$this->section(1), $this->section(2)];
        $reviews->update(['hide_title' => true]);
        $this->article($issue, attributes: ['section_id' => $articles->id, 'title' => ['en' => 'On Moss']]);
        $review = $this->article($issue, attributes: ['section_id' => $reviews->id, 'title' => ['en' => 'A Review']]);
        $this->article($issue, PublicationStatus::Queued, ['section_id' => $articles->id, 'title' => ['en' => 'Not online']]);
        // The version that readers see is not in the issue.
        $left = $this->article($issue, attributes: ['section_id' => $articles->id, 'title' => ['en' => 'In another issue now']]);
        $left->submission->update(['current_publication_id' => Publication::factory()->create(['submission_id' => $left->submission_id, 'status' => PublicationStatus::Published, 'issue_id' => null])->id]);

        $contents = new IssueVariables($issue->refresh())->issueToc()->toHtml();

        $this->assertStringContainsString('https://doi.org/10.1234/a&amp;b&#039;c">', $contents);
        $this->assertStringContainsString('On Moss', $contents);
        $this->assertStringContainsString("article/view/$review->submission_id", $contents);
        $this->assertSame(1, substr_count($contents, '<h3>'));
        $this->assertStringNotContainsString('Not online', $contents);
        $this->assertStringNotContainsString('In another issue now', $contents);
    }

    public function test_unpublishing_takes_the_articles_offline_until_the_next_time(): void
    {
        $this->actAs(Role::Manager);
        $previous = $this->issue(['published' => true, 'date_published' => '2025-01-01']);
        $issue = $this->issue(['published' => true, 'date_published' => '2026-01-01']);
        $this->journal->update(['current_issue_id' => $issue->id]);
        $article = $this->article($issue);
        $ahead = $this->article($issue, attributes: ['issue_assignment' => IssueAssignment::BeforeIssue]);

        $this->postJson("$this->url/$issue->id/unpublish")->assertOk()->assertJsonPath('data.isPublished', false);

        $this->assertSame($previous->id, $this->journal->refresh()->getAttribute('current_issue_id'));
        $this->assertSame(PublicationStatus::Scheduled, $article->refresh()->status);
        $this->assertSame(PublicationStatus::Published, $ahead->refresh()->status);
        $this->assertNotNull($issue->refresh()->date_published);
        $this->postJson("$this->url/$issue->id/unpublish")->assertConflict();
    }

    public function test_the_contents_show_what_will_be_online_with_the_issue(): void
    {
        $this->actAs(Role::Manager);
        $issue = $this->issue(['published' => true, 'date_published' => '2026-01-01']);
        $next = $this->issue();
        $first = $this->article($issue, attributes: ['version_stage' => 'AO', 'version_major' => 1]);
        $version = fn (PublicationStatus $status, ?Issue $issue, int $major) => Publication::factory()->create([
            'submission_id' => $first->submission_id, 'section_id' => $first->section_id, 'status' => $status, 'issue_id' => $issue?->id, 'version_stage' => 'VoR', 'version_major' => $major,
        ]);
        $contents = fn (Issue $issue) => [
            $this->getJson("$this->url/$issue->id/contents")->assertOk()->json('data.sections.*.articles.*.publicationId'),
            $this->getJson("$this->url/$issue->id")->json('data.articleCount'),
        ];
        $draft = $version(PublicationStatus::Queued, null, 1);

        $this->postJson("$this->url/$issue->id/unpublish")->assertOk();
        $this->assertSame($draft->id, $first->submission->refresh()->current_publication_id);
        $this->assertSame([[$first->id], 1], $contents($issue));
        $this->postJson("$this->url/$issue->id/publish")->assertOk();
        $this->assertSame($first->id, $first->submission->refresh()->current_publication_id);
        $this->assertSame([[$first->id], 1], $contents($issue));

        // A second version for the next issue is in that one, and the first stays until then.
        $second = $version(PublicationStatus::Scheduled, $next, 2);
        $this->assertSame([[$first->id], 1], $contents($issue));
        $this->assertSame([[$second->id], 1], $contents($next));
        // In the same issue only the later one counts.
        $third = $version(PublicationStatus::Scheduled, $next, 3);
        $this->assertSame([[$third->id], 1], $contents($next));

        $this->postJson("$this->url/$next->id/publish")->assertOk();
        $this->assertSame([[], 0], $contents($issue));
        $this->assertSame([[$third->id], 1], $contents($next));
    }

    public function test_a_deleted_issue_leaves_its_articles(): void
    {
        $this->actAs(Role::Manager);
        $issue = $this->issue(['published' => true, 'date_published' => now()]);
        $this->journal->update(['current_issue_id' => $issue->id]);
        $article = $this->article($issue);

        $this->deleteJson("$this->url/$issue->id")->assertNoContent();

        $article->refresh();
        $this->assertNull($article->issue_id);
        $this->assertSame(PublicationStatus::Queued, $article->status);
        $this->assertNull($this->journal->refresh()->getAttribute('current_issue_id'));
    }

    public function test_the_table_of_contents_is_arranged(): void
    {
        $this->actAs(Role::Manager);
        $issue = $this->issue();
        [$articles, $reviews] = [$this->section(1), $this->section(2)];
        $a = $this->article($issue, PublicationStatus::Scheduled, ['section_id' => $articles->id]);
        $b = $this->article($issue, PublicationStatus::Scheduled, ['section_id' => $articles->id]);
        $c = $this->article($issue, PublicationStatus::Scheduled, ['section_id' => $reviews->id]);

        $this->getJson("$this->url/$issue->id/contents")->assertOk()
            ->assertJsonPath('data.sections.*.sectionId', [$articles->id, $reviews->id])
            ->assertJsonPath('data.can.setAccess', false);

        $order = ['sections' => [
            ['sectionId' => $reviews->id, 'submissionIds' => [$c->submission_id, $a->submission_id]],
            ['sectionId' => $articles->id, 'submissionIds' => [$b->submission_id]],
        ]];
        $this->putJson("$this->url/$issue->id/contents", $order)->assertOk()
            ->assertJsonPath('data.hasCustomSectionOrder', true)
            ->assertJsonPath('data.sections.0.articles.*.submissionId', [$c->submission_id, $a->submission_id])
            ->assertJsonPath('data.sections.1.sectionId', $articles->id);
        $this->assertSame($reviews->id, $a->refresh()->section_id);

        $this->deleteJson("$this->url/$issue->id/contents/sectionOrder")->assertNoContent();
        $this->getJson("$this->url/$issue->id/contents")
            ->assertJsonPath('data.hasCustomSectionOrder', false)
            ->assertJsonPath('data.sections.0.sectionId', $articles->id);
    }

    public function test_only_what_is_in_the_issue_can_be_arranged(): void
    {
        $this->actAs(Role::Manager);
        $issue = $this->issue();
        $elsewhere = $this->article($this->issue(), PublicationStatus::Scheduled);

        $this->putJson("$this->url/$issue->id/contents", ['sections' => [
            ['sectionId' => Section::factory()->create()->id, 'submissionIds' => []],
        ]])->assertJsonValidationErrors('sections.0.sectionId');
        $this->putJson("$this->url/$issue->id/contents", ['sections' => [
            ['sectionId' => $this->section(1)->id, 'submissionIds' => [$elsewhere->submission_id]],
        ]])->assertConflict()->assertJsonPath('code', 'list_changed');
        $this->patchJson("$this->url/$issue->id/articles/$elsewhere->submission_id", ['access' => 'open'])->assertNotFound();
        $this->deleteJson("$this->url/$issue->id/articles/$elsewhere->submission_id")->assertNotFound();
    }

    public function test_access_and_removal_of_one_article(): void
    {
        $this->journal->update(['publishing_mode' => PublishingMode::Subscription]);
        $this->actAs(Role::Manager);
        $issue = $this->issue(['published' => true, 'date_published' => now(), 'access_status' => IssueAccess::Subscription]);
        $article = $this->article($issue);

        $this->patchJson("$this->url/$issue->id/articles/$article->submission_id", ['access' => 'open'])->assertOk()
            ->assertJsonPath('data.can.setAccess', true)
            ->assertJsonPath('data.sections.0.articles.0.access', 'open');
        $this->assertSame(PublicationAccess::Open, $article->refresh()->access_status);

        $this->deleteJson("$this->url/$issue->id/articles/$article->submission_id")->assertNoContent();
        $this->assertSame([null, PublicationStatus::Queued], [$article->refresh()->issue_id, $article->status]);
        $this->assertTrue(Submission::query()->whereKey($article->submission_id)->exists());
    }

    public function test_who_may_do_what(): void
    {
        $published = $this->issue(['published' => true, 'date_published' => now()]);
        $future = $this->issue();
        $section = $this->section(1, ['hide_author' => true]);
        $this->article($published, PublicationStatus::Published, ['section_id' => $section->id]);
        $this->article($published, PublicationStatus::Scheduled, ['section_id' => $section->id]);

        $this->getJson($this->url)->assertUnauthorized();

        $this->actAs(Role::Reviewer);
        $this->assertSame([$published->id], $this->getJson("$this->url?isPublished=0")->assertOk()->json('data.*.id'));
        $this->getJson("$this->url/$future->id")->assertForbidden();
        $this->getJson("$this->url/$published->id/contents")->assertOk()
            ->assertJsonCount(1, 'data.sections.0.articles')->assertJsonPath('data.sections.0.articles.0.authorsShort', null);

        $this->actAs(Role::SectionEditor);
        $this->getJson("$this->url/$future->id")->assertOk()->assertJsonPath('data.can.publish', false);
        foreach ([['postJson', ''], ['patchJson', "/$future->id"], ['deleteJson', "/$future->id"], ['postJson', "/$future->id/publish"], ['postJson', "/$published->id/unpublish"],
            ['postJson', "/$published->id/makeCurrent"], ['putJson', '/order'], ['putJson', "/$future->id/contents"], ['getJson', "/$future->id/galleys"]] as [$method, $path]) {
            $this->$method($this->url.$path)->assertForbidden();
        }

        $this->journal->update(['publishing_mode' => PublishingMode::None]);
        $this->actAs(Role::Reader);
        $this->getJson($this->url)->assertForbidden();
    }

    public function test_issues_of_another_journal_are_not_found(): void
    {
        $this->actAs(Role::Manager);
        $other = Issue::factory()->published()->create();

        $this->getJson("$this->url/$other->id")->assertNotFound();
        $this->patchJson("$this->url/$other->id", [])->assertNotFound();
        $this->postJson("$this->url/$other->id/unpublish")->assertNotFound();
        $this->getJson("$this->url/$other->id/contents")->assertNotFound();
    }

    public function test_lists_do_not_query_per_entry(): void
    {
        $this->actAs(Role::Manager);
        $issue = $this->issue();
        $this->article($issue, PublicationStatus::Scheduled);

        $this->assertSameQueries($this->url, fn () => Issue::factory()->count(4)->for($this->journal)->create());
        $this->assertSameQueries("$this->url/$issue->id/contents", fn () => collect(range(1, 3))->each(fn () => $this->article($issue, PublicationStatus::Scheduled)));
    }

    /** @param array<string, mixed> $attributes */
    private function issue(array $attributes = []): Issue
    {
        return Issue::factory()->for($this->journal)->create($attributes);
    }

    /** @param array<string, mixed> $attributes */
    private function section(int $position, array $attributes = []): Section
    {
        return Section::factory()->for($this->journal)->create(['seq' => $position, ...$attributes]);
    }
}
