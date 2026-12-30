<?php

namespace Tests\Feature;

use App\Enums\PressDecision;
use Tests\TestCase;

/** A review of a book as a file, see packages/review-export. */
final class ReviewExportTest extends TestCase
{
    public function test_an_internal_review_is_saved_in_each_format(): void
    {
        $this->as($this->editor)->decide(PressDecision::SendToInternalReview)->assertCreated();
        $review = $this->ask($this->person('Rosalind', 'Quillfeather', 'internalReviewer'));
        $this->review($review);
        $this->as($this->editor);
        $url = $this->to("reviewAssignments/$review->id/export");

        $xml = $this->get("$url?format=xml", ['Accept' => 'application/xml'])->assertOk()->assertHeader('Content-Type', 'application/xml')->getContent();
        $front = simplexml_load_string($xml)->front;
        $this->assertSame('Moss Press', (string) $front->{'journal-meta'}->{'journal-title-group'}->{'journal-title'});
        $this->assertSame('omp', (string) $front->{'journal-meta'}->{'journal-id'}['journal-id-type']);
        $this->assertSame('On moss', (string) $front->{'article-meta'}->{'title-group'}->{'article-title'});
        $this->assertStringContainsString('Rosalind Quillfeather', $xml);

        $forAuthor = $this->get("$url?format=html&forAuthor=1")->assertOk()->getContent();
        $this->assertStringContainsString('More about liverworts', $forAuthor);
        $this->assertStringNotContainsString('Quillfeather', $forAuthor);

        $pdf = $this->get("$url?format=pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);

        $this->as($this->author)->get("$url?format=pdf")->assertForbidden();
    }
}
