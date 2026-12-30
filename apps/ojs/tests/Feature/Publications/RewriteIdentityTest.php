<?php

namespace Tests\Feature\Publications;

use App\Models\Issue;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Doi;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** The rest is in the test of the core with this name. */
final class RewriteIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_issues_get_the_name_of_the_journal_with_their_articles(): void
    {
        $this->createSite();
        $journal = Journal::factory()->create(['path' => 'physics', 'name' => ['en' => 'Physics'], 'primary_locale' => 'en', 'print_issn' => '1234-5679']);
        $doi = Doi::factory()->create(['context_id' => $journal->id, 'status' => DoiStatus::Registered]);
        [$old, $new] = array_map(fn (string $date) => Issue::factory()->for($journal, 'context')->create(['published' => true, 'date_published' => $date]), ['2012-02-01', '2020-02-01']);
        $old->update(['doi_id' => $doi->id]);
        $future = Issue::factory()->for($journal, 'context')->create(['published' => false, 'date_published' => null]);

        $this->artisan('ojs:identity physics --year=2010-2015 --force')->expectsOutputToContain('1 changed')->assertSuccessful();

        $this->assertSame(['Physics', '1234-5679'], [$old->refresh()->journal_name->in('en'), $old->print_issn]);
        $this->assertSame(DoiStatus::Stale, $doi->refresh()->status);
        $this->assertTrue($new->refresh()->journal_name->isEmpty());

        $this->artisan('ojs:identity physics --all --force')->expectsOutputToContain('1 changed, 1 were like this already')->assertSuccessful();
        $this->assertTrue($future->refresh()->journal_name->isEmpty());
    }
}
