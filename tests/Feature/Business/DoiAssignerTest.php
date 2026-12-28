<?php

namespace Tests\Feature\Business;

use App\Dois\DoiAssigner;
use App\Dois\DoiProblem;
use App\Dois\DoiSettings;
use App\Dois\SuffixGenerator;
use App\Enums\DoiType;
use App\Enums\PublicationStatus;
use App\Enums\SubmissionLogEvent;
use App\Enums\VersionStage;
use App\Models\Doi;
use App\Models\EventLogEntry;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class DoiAssignerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
    }

    public function test_suffixes_end_with_check_digits(): void
    {
        $suffix = app(SuffixGenerator::class)->random();

        $this->assertMatchesRegularExpression('/^[0-9a-hjkmnp-tv-z]{6}\d{2}$/', $suffix);

        $number = 0;
        foreach (str_split(substr($suffix, 0, 6)) as $character) {
            $number = $number * 32 + strpos('0123456789abcdefghjkmnpqrstvwxyz', $character);
        }
        $this->assertSame(1, ($number * 100 + (int) substr($suffix, 6)) % 97);
    }

    public function test_it_gives_dois_to_the_publication_its_galleys_and_public_reviews(): void
    {
        $publication = $this->publication(['enabled_doi_types' => ['publication', 'representation', 'peerReview']]);
        $galley = Galley::factory()->for($publication)->create();
        $public = $this->review($publication, ['is_review_publicly_visible' => true]);
        $private = $this->review($publication);
        $cancelled = $this->review($publication, ['is_review_publicly_visible' => true, 'cancelled' => true]);

        $this->assertSame([], app(DoiAssigner::class)->assignTo($publication, null));

        $this->assertStringStartsWith('10.1234/', $publication->refresh()->doi->doi);
        $this->assertNotNull($galley->refresh()->doi_id);
        $this->assertNotNull($public->refresh()->doi_id);
        $this->assertNull($private->refresh()->doi_id);
        $this->assertNull($cancelled->refresh()->doi_id);
        $this->assertDatabaseCount('dois', 3);

        app(DoiAssigner::class)->assignTo($publication->fresh(), null);
        $this->assertDatabaseCount('dois', 3);
    }

    public function test_only_the_types_the_journal_wants(): void
    {
        $publication = $this->publication(['enabled_doi_types' => ['issue']]);
        $issue = Issue::factory()->for($publication->submission->journal)->create();

        $this->assertSame([], app(DoiAssigner::class)->assignTo($publication, null));
        $this->assertSame([], app(DoiAssigner::class)->assignToIssue($issue, null));

        $this->assertNull($publication->refresh()->doi_id);
        $this->assertNotNull($issue->refresh()->doi_id);
    }

    public function test_patterns(): void
    {
        $publication = $this->publication([
            'acronym' => ['en' => 'JP K'],
            'doi_suffix_type' => 'customPattern',
            'doi_publication_suffix_pattern' => '%j.v%vi%i.%Y.%a.%p',
        ]);
        $publication->forceFill([
            'issue_id' => Issue::factory()->for($publication->submission->journal)->create(['volume' => 3, 'number' => '2', 'year' => 2025])->id,
            'pages' => '10-20',
        ])->save();

        app(DoiAssigner::class)->assignTo($publication, null);

        $this->assertSame("10.1234/jpk.v3i2.2025.$publication->submission_id.10-20", $publication->refresh()->doi->doi);
    }

    public function test_a_pattern_that_cannot_be_filled_is_reported(): void
    {
        $publication = $this->publication(['doi_suffix_type' => 'customPattern', 'doi_publication_suffix_pattern' => 'v%v']);
        $this->assertSame(['issue_missing'], $this->problems($publication));

        $publication->submission->journal->forceFill(['doi_publication_suffix_pattern' => 'p%p'])->save();
        $this->assertSame(['value_missing'], $this->problems($publication->fresh()));

        $publication->forceFill(['pages' => '1 – 2'])->save();
        $this->assertSame(['invalid_characters'], $this->problems($publication->fresh()));

        $this->assertSame(0, Doi::count());
    }

    public function test_no_doi_is_given_twice(): void
    {
        $first = $this->publication(['doi_suffix_type' => 'customPattern', 'doi_publication_suffix_pattern' => 'same']);
        $second = Publication::factory()->for(Submission::factory()->for($first->submission->journal))->create();

        $this->assertSame([], $this->problems($first));
        $this->assertSame(['duplicate'], $this->problems($second));
    }

    public function test_without_a_prefix_or_with_suffixes_by_hand_nothing_is_created(): void
    {
        $this->assertSame(['prefix_missing'], $this->problems($this->publication(['doi_prefix' => null])));
        $this->assertSame(['manual_suffix'], $this->problems($this->publication(['doi_suffix_type' => 'customId'])));
    }

    public function test_versions_share_a_doi_unless_the_journal_wants_one_for_each(): void
    {
        $first = $this->publication(['doi_versioning' => false]);
        $second = $this->version($first, 2);
        app(DoiAssigner::class)->assignTo($second, null);
        $this->assertSame($second->refresh()->doi_id, $first->refresh()->doi_id);
        $third = $this->version($first, 3);
        app(DoiAssigner::class)->assignTo($third, null);
        $this->assertSame($first->doi_id, $third->refresh()->doi_id);

        $first = $this->publication(['doi_versioning' => true]);
        $minor = $this->version($first, 1, 1);
        $major = $this->version($first, 2);
        app(DoiAssigner::class)->assignTo($first, null);
        app(DoiAssigner::class)->assignTo($major, null);
        $this->assertSame($first->refresh()->doi_id, $minor->refresh()->doi_id);
        $this->assertNotSame($first->doi_id, $major->refresh()->doi_id);
    }

    public function test_galleys_and_reviews_go_with_their_versions(): void
    {
        $first = $this->publication(['doi_versioning' => false, 'enabled_doi_types' => ['publication', 'representation', 'peerReview']]);
        $first->forceFill(['status' => PublicationStatus::Published])->save();
        $review = $this->review($first, ['is_review_publicly_visible' => true]);
        $galley = fn (Publication $publication, string $label) => Galley::factory()->for($publication)->create(['label' => $label, 'locale' => 'en']);
        $second = $this->version($first, 1, 1);
        [$pdf, $copy, $html] = [$galley($first, 'PDF'), $galley($second, 'PDF'), $galley($second, 'HTML')];

        // Of a version that waits for its publication, too.
        app(DoiAssigner::class)->assignTo($first->fresh(), null);
        $this->assertNotNull($pdf->refresh()->doi_id);
        $this->assertSame($pdf->doi_id, $copy->refresh()->doi_id);
        $this->assertNull($html->refresh()->doi_id);
        $this->assertNotNull($review->refresh()->doi_id);

        // A review of an earlier version.
        $another = $this->review($first, ['is_review_publicly_visible' => true]);
        app(DoiAssigner::class)->assignTo($second->fresh(), null);
        $this->assertNotNull($another->refresh()->doi_id);
        $this->assertNotNull($html->refresh()->doi_id);
        $this->assertNotSame($copy->doi_id, $html->doi_id);
    }

    public function test_the_activity_log_tells_that_an_article_got_a_doi(): void
    {
        $publication = $this->publication(['enabled_doi_types' => ['publication', 'representation']]);
        $user = User::factory()->create();
        Galley::factory()->for($publication)->create();
        app(DoiAssigner::class)->assignTo($publication, $user);
        app(DoiAssigner::class)->assignTo($publication->fresh(), $user);

        $entry = EventLogEntry::query()->where('event_type', SubmissionLogEvent::MetadataUpdated)->sole();
        $this->assertSame([$publication->submission_id, $user->id], [$entry->assoc_id, $entry->user_id]);
    }

    public function test_the_types_of_older_settings_are_ignored(): void
    {
        $journal = Journal::factory()->create(['enable_dois' => true, 'enabled_doi_types' => ['publication', 'chapter']]);

        $this->assertSame([DoiType::Publication], new DoiSettings($journal->fresh())->types);
        $journal->forceFill(['enable_dois' => false])->save();
        $this->assertSame([], new DoiSettings($journal->fresh())->types);
    }

    /** @return list<string> */
    private function problems(Publication $publication): array
    {
        return array_map(fn (DoiProblem $problem) => $problem->code, app(DoiAssigner::class)->assignTo($publication, null));
    }

    /** @param array<string, mixed> $settings */
    private function publication(array $settings = []): Publication
    {
        $journal = Journal::factory()->create([
            'enable_dois' => true, 'doi_prefix' => '10.1234', 'doi_suffix_type' => 'default', 'enabled_doi_types' => ['publication'], ...$settings,
        ]);

        return $this->version(Publication::factory()->for(Submission::factory()->for($journal))->create(), 1, 0, false);
    }

    private function version(Publication $of, int $major, int $minor = 0, bool $new = true): Publication
    {
        $publication = $new ? Publication::factory()->for($of->submission)->create() : $of;
        $publication->forceFill(['version_stage' => VersionStage::VersionOfRecord, 'version_major' => $major, 'version_minor' => $minor])->save();

        return $publication;
    }

    /** @param array<string, mixed> $attributes */
    private function review(Publication $publication, array $attributes = []): ReviewAssignment
    {
        $round = ReviewRound::query()->firstWhere('submission_id', $publication->submission_id)
            ?? ReviewRound::factory()->create(['submission_id' => $publication->submission_id, 'publication_id' => $publication->id]);

        return ReviewAssignment::factory()->for($round)->create(['date_completed' => now(), 'date_considered' => now(), 'considered' => 2, ...$attributes]);
    }
}
