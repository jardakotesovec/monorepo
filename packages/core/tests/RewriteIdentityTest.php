<?php

namespace Pkp\Core\Tests;

use Illuminate\Testing\PendingCommand;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;

final class RewriteIdentityTest extends TestCase
{
    use RefreshDatabase;

    private Context $context;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->context = Context::factory()->create(['path' => 'moss', 'name' => ['en' => 'Moss', 'fr_CA' => 'Mousse'], 'primary_locale' => 'en']);
    }

    public function test_what_was_published_before_gets_the_present_name(): void
    {
        $doi = Doi::factory()->create(['context_id' => $this->context->id, 'status' => DoiStatus::Registered]);
        $old = $this->published('2015-06-01', ['doi_id' => $doi->id]);
        $waiting = $this->published('2015-06-01', ['status' => PublicationStatus::Scheduled]);
        $elsewhere = $this->published('2015-06-01', context: Context::factory()->create());

        $this->rewrite('--all')->expectsOutputToContain('1 changed, 0 were like this already')->assertSuccessful();

        $this->assertSame(['en' => 'Moss', 'fr_CA' => 'Mousse'], $old->refresh()->journal_name->all());
        $this->assertSame('en', $old->journal_primary_locale);
        $this->assertSame(DoiStatus::Stale, $doi->refresh()->status);
        $this->assertTrue($waiting->refresh()->journal_name->isEmpty(), 'It gets the name when it is published.');
        $this->assertTrue($elsewhere->refresh()->journal_name->isEmpty());

        $this->rewrite('--all')->expectsOutputToContain('0 changed, 1 were like this already')->assertSuccessful();
    }

    public function test_some_years_can_have_the_name_of_then(): void
    {
        [$first, $second, $third] = [$this->published('2009-12-31'), $this->published('2012-01-01'), $this->published('2020-05-05')];

        $this->rewrite('--year=2009-2011 --year=2012 --set="contextName.en=Old Moss" --set=contextName.fr_CA= --set="publisher=Moss & Sons"')->assertSuccessful();

        foreach ([$first, $second] as $publication) {
            $this->assertSame(['Old Moss', null, 'Moss & Sons'], [$publication->refresh()->journal_name->in('en'), $publication->journal_name->in('fr_CA'), $publication->publisher]);
        }

        $this->assertTrue($third->refresh()->journal_name->isEmpty());

        $this->rewrite("--submission=$third->submission_id")->assertSuccessful();
        $this->assertSame('Moss', $third->refresh()->journal_name->in('en'));
        $this->rewrite("--publication=$third->id --set=contextName.en=Lichen")->assertSuccessful();
        $this->assertSame('Lichen', $third->refresh()->journal_name->in('en'));
    }

    public function test_it_says_what_is_wrong_before_it_changes_anything(): void
    {
        $publication = $this->published('2015-06-01');

        foreach ([
            '' => 'one of --publication', '--all --year=2015' => 'one of --publication', '--year=15' => '[15] is no year', '--all --set=name=Moss' => 'What does [name=Moss] mean',
            '--all --set=contextName=Moss' => 'Names have a language', '--all --set=contextName.en=' => 'a name in the main language',
            '--all --set=contextName.zz=Moss' => '[zz] is no language', '--all --set=contextPrimaryLocale=e' => '[contextPrimaryLocale=e]: ',
            '--submission=x' => '[x] is no number', '--submission=0' => 'Nothing of this is published', '--year=2012-2010' => 'Nothing of this is published',
        ] as $options => $message) {
            $this->rewrite($options)->expectsOutputToContain($message)->assertExitCode(2);
        }

        $command = config('pkp.app').':identity';
        $this->artisan("$command nobody --all --force")->expectsOutputToContain('nothing with the path [nobody]')->assertExitCode(2);
        $this->artisan("$command moss --all")->expectsConfirmation('This changes what is published. Do you have a backup?', 'no')->assertFailed();
        $this->assertTrue($publication->refresh()->journal_name->isEmpty());
    }

    private function rewrite(string $options): PendingCommand
    {
        return $this->artisan(config('pkp.app').":identity moss $options --force");
    }

    /** @param array<string, mixed> $attributes */
    private function published(string $date, array $attributes = [], ?Context $context = null): Publication
    {
        $publication = Submission::factory()->for($context ?? $this->context, 'context')->create()->currentPublication()->firstOrFail();
        $publication->update(['status' => PublicationStatus::Published, 'date_published' => $date, ...$attributes]);

        return $publication;
    }
}
