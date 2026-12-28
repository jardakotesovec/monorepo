<?php

namespace Tests\Feature\Publications;

use App\Enums\IssueAssignment;
use App\Enums\PublicationStatus;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\Submission;
use Illuminate\Support\Facades\DB;

final class SimplifyPublicationStatesTest extends PublicationTestCase
{
    public function test_the_choice_of_the_editor_survives(): void
    {
        $future = Issue::factory()->for($this->journal)->create(['published' => false]);
        $online = Issue::factory()->for($this->journal)->create(['published' => true]);
        $publications = [];

        foreach ([[6, null], [6, $future->id], [6, $online->id], [7, $future->id]] as [$status, $issueId]) {
            $publications[] = $id = $this->submission(['issue_id' => $issueId])->current_publication_id;
            DB::table('publications')->where('publication_id', $id)->update(['status' => $status]);
        }

        $draft = Submission::factory()->draft()->for($this->journal)->create(['date_submitted' => now()]);

        (require database_path('migrations/2026_02_03_000101_simplify_publication_states.php'))->up();

        $this->assertSame(
            [IssueAssignment::NoIssue, IssueAssignment::BeforeIssue, IssueAssignment::PublishedIssue, IssueAssignment::WithIssue],
            array_map(fn (int $id) => Publication::find($id)->issueAssignment(), $publications),
        );
        $this->assertSame(PublicationStatus::Queued, Publication::find($publications[0])->status);
        $this->assertNull($draft->fresh()->date_submitted);
    }
}
