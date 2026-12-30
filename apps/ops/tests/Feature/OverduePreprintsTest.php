<?php

namespace Tests\Feature;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Upgrade\Baseline;
use Tests\TestCase;

/** What the upgrade does with preprints that version 3 scheduled and never posted. */
final class OverduePreprintsTest extends TestCase
{
    public function test_those_whose_date_has_passed_go_back_to_the_moderators(): void
    {
        $overdue = $this->scheduled(today()->subYear());
        $undated = $this->scheduled(null);
        $waiting = $this->scheduled(today()->addMonth());
        $online = $this->scheduled(today()->subMonth(), SubmissionStatus::Published);
        Publication::factory()->create(['submission_id' => $online->id, 'status' => PublicationStatus::Published, 'date_published' => today()->subYear()]);

        // A server that began with version 4 posts them itself, at most an hour late.
        $this->upgrade();
        $this->assertSame(PublicationStatus::Scheduled, $overdue->currentPublication()->sole()->status);

        DB::table('migrations')->where('migration', 'like', '2026_01_01_%')->update(['batch' => Baseline::BEFORE_ANY_BATCH]);
        $log = Log::spy();
        $this->upgrade();

        // The command that upgrades shows it.
        $log->shouldHaveReceived('warning')->once()->withArgs(fn (string $message) => str_starts_with($message, '3 preprints') && str_contains($message, "$overdue->id, $undated->id, $online->id"));

        foreach ([[$overdue, SubmissionStatus::Queued], [$undated, SubmissionStatus::Queued], [$online, SubmissionStatus::Published]] as [$submission, $status]) {
            $this->assertSame(PublicationStatus::Queued, $submission->currentPublication()->sole()->status);
            $this->assertSame($status, $submission->refresh()->status);
        }

        $this->assertSame([PublicationStatus::Scheduled, SubmissionStatus::Scheduled], [$waiting->currentPublication()->sole()->status, $waiting->refresh()->status]);
    }

    private function scheduled(?CarbonInterface $date, SubmissionStatus $status = SubmissionStatus::Scheduled): Submission
    {
        $submission = Submission::factory()->create(['context_id' => $this->server->id, 'status' => $status]);
        $submission->currentPublication()->sole()->update(['status' => PublicationStatus::Scheduled, 'date_published' => $date]);

        return $submission;
    }

    private function upgrade(): void
    {
        (require database_path('migrations/2026_02_11_000101_return_overdue_preprints_to_the_moderators.php'))->up();
    }
}
