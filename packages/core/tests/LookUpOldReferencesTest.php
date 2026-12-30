<?php

namespace Pkp\Core\Tests;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Pkp\Core\Enums\CitationProcessingStatus as Status;
use Pkp\Core\Jobs\LookUpReference;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;

final class LookUpOldReferencesTest extends TestCase
{
    use RefreshDatabase;

    private Context $context;

    /** @var array<string, Citation> */
    private array $references;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        Queue::fake();
        $this->context = Context::factory()->create(['path' => 'moss', 'citations_metadata_lookup' => true]);
        $publication = Submission::factory()->for($this->context, 'context')->create()->currentPublication()->firstOrFail();

        foreach (['old', 'new', 'failed', 'queued', 'done'] as $name) {
            $this->references[$name] = Citation::factory()->create(['publication_id' => $publication->id]);
        }

        DB::table('citation_settings')->where(['citation_id' => $this->references['old']->id, 'setting_name' => 'processingStatus'])->delete();
        $this->references['failed']->update(['processing_status' => Status::Failed]);
        $this->references['queued']->update(['processing_status' => Status::Queued]);
        $this->references['done']->update(['processing_status' => Status::Processed]);
    }

    public function test_references_that_nobody_has_looked_up_go_to_the_queue(): void
    {
        $this->artisan($this->command().' moss --status')->expectsOutputToContain('Not Processed')->assertSuccessful();
        Queue::assertNothingPushed();

        $this->artisan($this->command().' moss --limit=1')->assertSuccessful();
        $this->assertQueued('old');
        $this->artisan($this->command())->assertSuccessful();
        $this->assertQueued('old', 'new');
        $this->assertSame(Status::Queued, $this->references['old']->refresh()->processing_status);
        $this->artisan($this->command())->assertSuccessful();
        $this->assertQueued('old', 'new');
    }

    public function test_those_that_were_not_finished_can_go_there_again(): void
    {
        $this->artisan($this->command().' --unfinished --submission='.$this->references['old']->publication()->firstOrFail()->submission_id)->assertSuccessful();

        $this->assertQueued('old', 'new', 'failed', 'queued');
    }

    public function test_nothing_is_looked_up_where_nobody_wants_it(): void
    {
        $this->context->update(['citations_metadata_lookup' => false]);

        $this->artisan($this->command().' moss')->expectsOutputToContain('References are not looked up here')->assertSuccessful();
        $this->artisan($this->command().' nobody')->assertExitCode(2);
        $this->artisan($this->command().' --limit=some')->assertExitCode(2);
        $this->artisan($this->command().' --submission=some')->assertExitCode(2);
        Queue::assertNothingPushed();
    }

    private function command(): string
    {
        return config('pkp.app').':references:lookup';
    }

    private function assertQueued(string ...$names): void
    {
        $this->assertEqualsCanonicalizing(
            array_map(fn (string $name) => $this->references[$name]->id, $names),
            Queue::pushed(LookUpReference::class)->pluck('citationId')->all(),
        );
    }
}
