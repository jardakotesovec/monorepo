<?php

namespace Tests\Feature\Business;

use App\Models\Issue;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Dois\DoiAssigner;
use Pkp\Core\Dois\DoiEntry;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Dois\DoiProblem;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Dois\SuffixGenerator;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Galleys\Galley;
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
        $issue = Issue::factory()->for($publication->submission->context)->create();

        $this->assertSame([], app(DoiAssigner::class)->assignTo($publication, null));
        $this->assertNull(app(DoiAssigner::class)->assign(app(DoiItems::class)->of($issue)[0], new DoiSettings($issue->context), null));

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
            'issue_id' => Issue::factory()->for($publication->submission->context)->create(['volume' => 3, 'number' => '2', 'year' => 2025])->id,
            'pages' => '10-20',
        ])->save();

        app(DoiAssigner::class)->assignTo($publication, null);

        $this->assertSame("10.1234/jpk.v3i2.2025.$publication->submission_id.10-20", $publication->refresh()->doi->doi);
    }

    /** The small letter of İ has an i in it, and 3.6 keeps that. */
    public function test_initials_are_as_in_version_3(): void
    {
        $publication = $this->publication(['acronym' => ['en' => 'İÜ ÉK'], 'doi_suffix_type' => 'customPattern', 'doi_publication_suffix_pattern' => '%j']);

        app(DoiAssigner::class)->assignTo($publication, null);

        $this->assertSame('10.1234/ik', $publication->refresh()->doi->doi);
    }

    public function test_a_pattern_that_cannot_be_filled_is_reported(): void
    {
        $publication = $this->publication(['doi_suffix_type' => 'customPattern', 'doi_publication_suffix_pattern' => 'v%v']);
        $this->assertSame(['issue_missing'], $this->problems($publication));

        $publication->submission->context->forceFill(['doi_publication_suffix_pattern' => 'p%p'])->save();
        $this->assertSame(['value_missing'], $this->problems($publication->fresh()));

        $publication->forceFill(['pages' => '1 – 2'])->save();
        $this->assertSame(['invalid_characters'], $this->problems($publication->fresh()));

        $this->assertSame(0, Doi::count());
    }

    public function test_no_doi_is_given_twice(): void
    {
        $first = $this->publication(['doi_suffix_type' => 'customPattern', 'doi_publication_suffix_pattern' => 'same']);
        $second = Publication::factory()->for(Submission::factory()->for($first->submission->context))->create();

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

    /** A type that is only in types() can be chosen in the settings, and then nothing ever gets a DOI. */
    public function test_every_type_is_in_the_list_of_something(): void
    {
        $article = $this->publication();
        Galley::factory()->for($article)->create();
        $this->review($article, ['is_review_publicly_visible' => true]);
        $issue = Issue::factory()->for($article->submission->context)->create();
        $items = app(DoiItems::class);

        $this->assertEqualsCanonicalizing(array_keys($items->types()), array_column([...$items->of($article), ...$items->of($issue)], 'type'));
    }

    /** Without an order PostgreSQL gives a row that was changed last. */
    public function test_reviews_are_listed_by_their_number(): void
    {
        $article = $this->publication();
        $reviews = [$this->review($article, ['is_review_publicly_visible' => true]), $this->review($article, ['is_review_publicly_visible' => true])];
        $reviews[0]->update(['reviewer_id' => $reviews[1]->reviewer_id]);

        $entries = array_filter(app(DoiItems::class)->of($article), fn (DoiEntry $entry) => $entry->type === IdentifiedKind::REVIEW);
        $this->assertSame(array_column($reviews, 'id'), array_map(fn (DoiEntry $entry) => $entry->item->getKey(), array_values($entries)));
    }

    public function test_all_versions_are_loaded_at_once(): void
    {
        $first = $this->publication(['doi_versioning' => false, 'enabled_doi_types' => ['publication', 'representation']]);
        app(DoiAssigner::class)->assignTo($first, null);
        $count = function () use ($first): int {
            DB::flushQueryLog();
            app(DoiAssigner::class)->assignTo($first->fresh(), null);

            return count(DB::getQueryLog());
        };
        DB::enableQueryLog();
        $this->version($first, 1, 1);
        $few = $count();

        foreach ([2, 3, 4] as $minor) {
            $this->version($first, 1, $minor);
        }

        $this->assertSame($few, $count());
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

        $this->assertSame([IdentifiedKind::WORK], array_keys(new DoiSettings($journal->fresh())->types));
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
