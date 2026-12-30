<?php

namespace Tests\Feature\Plugins;

use App\Enums\PressDecision;
use Pkp\Core\Enums\DecisionType;
use Tests\TestCase;

/** That the report works for a press, which has two stages with reviews. What it says in detail is tested with journals. */
final class ReviewsReportTest extends TestCase
{
    public function test_it_has_the_reviews_of_both_stages(): void
    {
        $this->as($this->editor)->decide(PressDecision::SendToInternalReview)->assertCreated();
        $this->review($this->ask($this->person('Rosalind', 'Quillfeather', 'internalReviewer')));
        $this->as($this->editor)->decide(DecisionType::SendToReview)->assertCreated();
        $this->ask($this->person('Dorothea', 'Naysayer', 'externalReviewer'));

        $lines = explode("\n", trim($this->as($this->manager)->get($this->url('statistics/reports/reviews'))->assertOk()->streamedContent()));

        $this->assertCount(3, $lines);
        $this->assertStringStartsWith("\"Internal Review\",1,\"On moss\",{$this->submission->id},quillfeather,", $lines[1]);
        $this->assertStringContainsString('More about liverworts, please.', $lines[1]);
        $this->assertStringStartsWith("\"External Review\",1,\"On moss\",{$this->submission->id},naysayer,", $lines[2]);
    }
}
