<?php

namespace Tests\Feature\ImportExport;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\ToolRunStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\ImportExport\Progress;
use Pkp\Core\Jobs\RunTool;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\ToolRun;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class ToolApiTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->createSite();
        $this->journal = Journal::factory()->create(['path' => 'physics']);
        $this->manager = $this->userWithRole(Role::Manager, $this->journal, ['permit_settings' => true]);
        app(Extensions::class)->add(ImportExportTool::class, NotesTool::class);
    }

    public function test_the_list_has_what_the_page_of_a_tool_needs(): void
    {
        $tool = collect($this->actingAs($this->manager)->getJson($this->url('tools'))->assertOk()->json('data'))->firstWhere('name', 'notes');

        $this->assertSame(['read', 'numbers'], array_column($tool['operations'], 'name'));
        $this->assertSame(['import', ['txt'], null], [$tool['operations'][0]['type'], $tool['operations'][0]['accepts'], $tool['operations'][0]['selects']]);
        $this->assertSame(['export', null, 'submissions'], [$tool['operations'][1]['type'], $tool['operations'][1]['accepts'], $tool['operations'][1]['selects']]);
        $this->assertSame(['end', 'withJournal'], array_column($tool['operations'][1]['options'], 'name'));
        $this->assertSame('.', $tool['operations'][1]['values']['end']);
        $this->getJson($this->url('tools/notes'))->assertOk()->assertJsonPath('data.title', 'Notes');
        $this->getJson($this->url('tools/other'))->assertNotFound();
    }

    public function test_only_who_may_do_what_the_tool_does(): void
    {
        $limited = $this->userWithRole(Role::Manager, $this->journal, ['permit_settings' => false]);
        $names = collect($this->actingAs($limited)->getJson($this->url('tools'))->assertOk()->json('data'))->pluck('name');
        $this->assertNotContains('notes', $names);
        $this->getJson($this->url('tools/notes'))->assertForbidden();
        $this->postJson($this->url('tools/notes/runs'), ['operation' => 'numbers', 'all' => true])->assertForbidden();

        $this->actingAs($this->userWithRole(Role::Author, $this->journal))->getJson($this->url('tools'))->assertForbidden();
        $this->getJson($this->url('toolRuns'))->assertForbidden();
    }

    public function test_an_export_of_what_was_chosen(): void
    {
        [$first, $second] = Submission::factory()->count(2)->for($this->journal)->create();
        $run = $this->actingAs($this->manager)->postJson($this->url('tools/notes/runs'), ['operation' => 'numbers', 'ids' => [$first->id], 'options' => ['end' => '!', 'withJournal' => true]])
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'done')
            ->assertJsonPath('data.counts.Articles', 1)
            ->json('data');

        $this->assertMatchesRegularExpression('/^physics-notes-numbers-\d{8}-\d{4}\.txt$/', $run['result']['name']);
        $this->assertSame("$first->id!physics", $this->get($run['result']['url'])->assertOk()->streamedContent());

        $all = $this->postJson($this->url('tools/notes/runs'), ['operation' => 'numbers', 'all' => true])->json('data');
        $this->assertSame("$first->id,$second->id.", $this->get($all['result']['url'])->streamedContent());
        $this->getJson($this->url('toolRuns?tool=notes'))->assertOk()->assertJsonPath('data.*.id', [$all['id'], $run['id']]);
        $this->getJson($this->url('toolRuns?tool=other'))->assertJsonCount(0, 'data');
    }

    public function test_input_that_makes_no_sense(): void
    {
        $elsewhere = Submission::factory()->create();
        $url = $this->url('tools/notes/runs');
        $this->actingAs($this->manager);

        $this->postJson($url, ['operation' => 'destroy'])->assertJsonValidationErrors('operation');
        $this->postJson($url, ['operation' => 'numbers'])->assertJsonValidationErrors('ids');
        $this->postJson($url, ['operation' => 'numbers', 'ids' => []])->assertJsonValidationErrors('ids');
        $this->postJson($url, ['operation' => 'numbers', 'ids' => [$elsewhere->id]])->assertJsonValidationErrors('ids');
        $this->postJson($url, ['operation' => 'numbers', 'all' => true, 'ids' => [1]])->assertJsonValidationErrors('ids');
        $this->postJson($url, ['operation' => 'numbers', 'all' => true, 'options' => ['end' => 'far too long']])->assertJsonValidationErrors('options.end');
        $this->postJson($url, ['operation' => 'numbers', 'all' => true, 'uploadId' => 1])->assertJsonValidationErrors('uploadId');
        $this->postJson($url, ['operation' => 'read'])->assertJsonValidationErrors('uploadId');
        $this->assertSame(0, ToolRun::count());
    }

    public function test_an_import(): void
    {
        $this->import("Letters\nodd\nReviews")
            ->assertJsonPath('data.status', 'done')
            ->assertJsonPath('data.counts.Sections', 2)
            ->assertJsonPath('data.warningCount', 1)
            ->assertJsonPath('data.messages.0.level', 'warning')
            ->assertJsonPath('data.messages.0.text', 'This is odd.')
            ->assertJsonPath('data.messages.0.place', 'Line 2')
            ->assertJsonPath('data.sourceName', 'notes.txt')
            ->assertJsonPath('data.result', null);

        $this->assertSame(2, $this->journal->sections()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_postgresql_makes_new_plans_while_an_import_fills_the_tables(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Only PostgreSQL has this setting.');
        }

        $this->import('plans')->assertJsonPath('data.messages.0.text', 'force_custom_plan');
    }

    public function test_messages_are_in_the_language_in_which_somebody_works(): void
    {
        $this->journal->update(['primary_locale' => 'fr_CA', 'supported_locales' => ['fr_CA', 'en']]);

        foreach (['en', 'fr_CA'] as $locale) {
            $this->actingAs($this->manager)->postJson($this->url('tools/notes/runs'), ['operation' => 'numbers', 'all' => true], ['Accept-Language' => $locale])->assertAccepted();
            $this->assertSame($locale, ToolRun::query()->latest('tool_run_id')->first()->locale());
        }
    }

    public function test_an_import_with_errors_leaves_nothing_behind_and_names_all_of_them(): void
    {
        $this->import("Letters\nbad\nReviews\nbad")
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.items', [])
            ->assertJsonPath('data.messages.*.place', ['Line 2', 'Line 4']);

        $this->assertSame(0, $this->journal->sections()->count());
    }

    public function test_an_unexpected_error_is_for_the_log_and_not_for_the_manager(): void
    {
        Exceptions::fake();
        $this->import("Letters\ncrash")
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.messages.0.text', __('manager.importExport.error.unexpected'));

        Exceptions::assertReportedCount(1);
        $this->assertSame(0, $this->journal->sections()->count());
    }

    public function test_a_run_is_only_for_who_started_it(): void
    {
        Storage::disk('local')->put('x', '');
        $run = ToolRun::factory()->for($this->journal)->for($this->manager)->create(['tool' => 'notes', 'status' => ToolRunStatus::Done, 'result_name' => 'a.txt']);
        Storage::disk('local')->put($run->resultPath(), 'secret');
        $other = $this->userWithRole(Role::Manager, $this->journal, ['permit_settings' => true]);

        $this->actingAs($other)->getJson($this->url('toolRuns'))->assertJsonCount(0, 'data');
        $this->getJson($this->url("toolRuns/$run->id"))->assertForbidden();
        $this->getJson($this->url("toolRuns/$run->id/file"))->assertForbidden();
        $this->deleteJson($this->url("toolRuns/$run->id"))->assertForbidden();

        $this->actingAs($this->manager)->get($this->url("toolRuns/$run->id/file"))->assertOk();
        $this->deleteJson($this->url("toolRuns/$run->id"))->assertNoContent();
        Storage::disk('local')->assertMissing($run->resultPath());
    }

    public function test_choices_for_every_kind(): void
    {
        $submission = Submission::factory()->for($this->journal)->create();
        $publication = Publication::factory()->for($submission)->create(['title' => ['en' => 'On <i>moss</i>']]);
        $submission->update(['current_publication_id' => $publication->id]);
        Submission::factory()->create();

        $this->actingAs($this->manager)->getJson($this->url('tools/notes/operations/numbers/choices'))->assertOk()
            ->assertJsonPath('data', [['id' => $submission->id, 'title' => 'On moss', 'note' => null]])
            ->assertJsonPath('meta.total', 1);
        $this->getJson($this->url('tools/notes/operations/numbers/choices?search=moss'))->assertJsonCount(1, 'data');
        $this->getJson($this->url('tools/notes/operations/numbers/choices?search=fern'))->assertJsonCount(0, 'data');
        $this->getJson($this->url('tools/notes/operations/read/choices'))->assertNotFound();
    }

    public function test_choices_are_narrowed(): void
    {
        $section = Section::factory()->create(['journal_id' => $this->journal->id, 'title' => ['en' => 'Reviews']]);
        $done = Submission::factory()->for($this->journal)->create(['stage_id' => WorkflowStage::Done, 'date_last_activity' => now()->subDays(40)]);
        $done->update(['current_publication_id' => Publication::factory()->for($done)->create(['section_id' => $section->id])->id]);
        $new = Submission::factory()->for($this->journal)->create(['stage_id' => WorkflowStage::Submission, 'date_last_activity' => now()]);
        $url = $this->url('tools/notes/operations/numbers/choices');
        $ids = fn (string $query) => collect($this->getJson("$url?$query")->assertOk()->json('data'))->pluck('id')->all();

        $response = $this->actingAs($this->manager)->getJson($url)->assertOk();
        $this->assertSame(['stages', 'sectionIds', 'daysInactive'], array_column($response->json('filters'), 'name'));
        $this->assertContains(['value' => $section->id, 'label' => 'Reviews'], $response->json('filters.1.options'));

        $this->assertSame([$new->id, $done->id], $ids(''));
        $this->assertSame([$done->id], $ids('stages[]=done'));
        $this->assertSame([$new->id, $done->id], $ids('stages[]=done&stages[]=submission'));
        $this->assertSame([$done->id], $ids("sectionIds[]=$section->id"));
        $this->assertSame([$done->id], $ids('daysInactive=30'));
        $this->getJson("$url?stages[]=5")->assertUnprocessable();
        $this->getJson("$url?sectionIds[]=".Section::factory()->create()->id)->assertUnprocessable();
    }

    public function test_the_job_waits_for_others_and_never_repeats_what_is_done(): void
    {
        Queue::fake();
        $run = ToolRun::factory()->for($this->journal)->for($this->manager)->create(['tool' => 'notes', 'operation' => 'read', 'source_name' => 'a.txt']);
        Storage::disk('local')->put($run->sourcePath(), 'Letters');

        // Another import works on the journal.
        $other = ToolRun::factory()->for($this->journal)->create(['source_name' => 'b.txt', 'status' => ToolRunStatus::Running]);
        app(Progress::class)->set($other, 0, null);
        $this->work($run)->assertReleased();
        app(Progress::class)->forget($other);

        // Another worker has this one.
        app(Progress::class)->set($run, 0, null);
        $this->work($run)->assertReleased();
        app(Progress::class)->forget($run);

        $this->work($run)->assertNotReleased();
        $this->work($run);
        $this->assertSame(1, $this->journal->sections()->count());

        // It was stopped in the middle again and again.
        $run->update(['status' => ToolRunStatus::Running, 'starts' => 3]);
        $this->work($run);
        $this->assertSame(ToolRunStatus::Failed, $run->refresh()->status);
        $this->assertSame(__('manager.importExport.error.stopped'), $run->outcome()->messages()[0]['text']);
    }

    public function test_what_another_worker_has_taken_over_does_not_count_twice(): void
    {
        Queue::fake();
        $run = ToolRun::factory()->for($this->journal)->for($this->manager)->create(['tool' => 'notes', 'operation' => 'read', 'source_name' => 'a.txt']);
        Storage::disk('local')->put($run->sourcePath(), "Letters\nother worker");

        $this->work($run);

        $this->assertSame(0, $this->journal->sections()->count());
        // How it ended is for the other one to say.
        $this->assertSame([ToolRunStatus::Running, null], [$run->refresh()->status, $run->report]);
    }

    public function test_only_one_worker_at_a_time_looks_whether_it_can_begin(): void
    {
        Queue::fake();
        $run = ToolRun::factory()->for($this->journal)->for($this->manager)->create(['tool' => 'notes', 'operation' => 'read', 'source_name' => 'a.txt']);
        Storage::disk('local')->put($run->sourcePath(), 'Letters');
        $lock = Cache::lock("tool-runs:{$this->journal->id}", 30);
        $lock->get();

        $this->work($run)->assertReleased();
        $this->assertSame([ToolRunStatus::Waiting, 0], [$run->refresh()->status, $run->starts]);

        $lock->release();
        $this->work($run)->assertNotReleased();
        $this->assertSame(ToolRunStatus::Done, $run->refresh()->status);
    }

    public function test_a_run_that_nobody_takes_up_is_overdue(): void
    {
        $run = ToolRun::factory()->for($this->journal)->for($this->manager)->create(['tool' => 'notes']);
        $url = $this->url("toolRuns/$run->id");

        $this->actingAs($this->manager)->getJson($url)->assertOk()->assertJsonPath('data.isOverdue', false);
        $this->travel(4)->minutes();
        $this->getJson($url)->assertJsonPath('data.isOverdue', true);
        $run->update(['status' => ToolRunStatus::Running]);
        $this->getJson($url)->assertJsonPath('data.isOverdue', false);
    }

    public function test_who_has_lost_the_rights_in_the_meantime_gets_nothing(): void
    {
        Queue::fake();
        $run = fn () => ToolRun::factory()->for($this->journal)->for($this->manager)->create(['tool' => 'notes', 'operation' => 'numbers', 'result_name' => 'a.txt', 'input' => ['ids' => null, 'options' => []]]);
        $this->work($done = $run());
        $this->assertSame(ToolRunStatus::Done, $done->refresh()->status);
        $this->actingAs($this->manager)->getJson($this->url("toolRuns/$done->id"))->assertOk();
        [$first, $second] = [$run(), $run()];

        $this->manager->update(['disabled' => true]);
        $this->work($first);
        $this->manager->update(['disabled' => false]);
        // Still a manager, but without what this tool needs.
        $this->manager->memberships()->sole()->userGroup->update(['permit_settings' => false]);
        app(AccessResolver::class)->forget();
        $this->work($second);

        foreach ([$first, $second] as $refused) {
            $this->assertSame(ToolRunStatus::Failed, $refused->refresh()->status);
            $this->assertSame(__('manager.importExport.error.notAllowed'), $refused->outcome()->messages()[0]['text']);
            Storage::disk('local')->assertMissing($refused->resultPath());
        }

        $this->actingAs($this->manager->fresh())->getJson($this->url('toolRuns'))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($this->url("toolRuns/$done->id"))->assertForbidden();
        $this->getJson($this->url("toolRuns/$done->id/file"))->assertForbidden();
    }

    public function test_what_is_old_is_deleted_with_its_files(): void
    {
        $old = ToolRun::factory()->for($this->journal)->create(['date_created' => now()->subDays(8), 'result_name' => 'a.txt']);
        $new = ToolRun::factory()->for($this->journal)->create(['result_name' => 'a.txt']);
        Storage::disk('local')->put($old->resultPath(), '');
        Storage::disk('local')->put($new->resultPath(), '');

        $this->artisan('model:prune', ['--model' => [ToolRun::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        Storage::disk('local')->assertMissing($old->resultPath());
        Storage::disk('local')->assertExists($new->resultPath());
    }

    public function test_the_commands(): void
    {
        $submission = Submission::factory()->for($this->journal)->create();
        $directory = sys_get_temp_dir().'/'.uniqid('ojs-tools-', true);
        mkdir($directory);
        file_put_contents("$directory/good.txt", "Letters\nodd");
        file_put_contents("$directory/bad.txt", "Reviews\nbad");

        try {
            $this->artisan('ojs:tools', ['context' => 'physics'])->expectsOutputToContain('numbers')->assertSuccessful();
            $this->artisan('ojs:export', ['tool' => 'notes', 'context' => 'physics', 'file' => "$directory/out.txt", '--option' => ['withJournal', 'end=;']])->assertSuccessful();
            $this->assertSame("$submission->id;physics", file_get_contents("$directory/out.txt"));
            $this->artisan('ojs:export', ['tool' => 'notes', 'context' => 'physics', 'file' => "$directory/out.txt", 'operation' => 'numbers', 'ids' => ['0']])
                ->expectsOutputToContain('There is nothing with the id 0')->assertExitCode(2);
            $this->artisan('ojs:export', ['tool' => 'notes', 'context' => 'physics', 'file' => "$directory/out.txt", '--option' => ['colour=red']])->assertExitCode(2);

            $this->artisan('ojs:import', ['tool' => 'notes', 'context' => 'physics', 'file' => "$directory/good.txt", '--user' => 'nobody-there'])->assertExitCode(2);
            $this->artisan('ojs:import', ['tool' => 'notes', 'context' => 'physics', 'file' => "$directory/good.txt", '--user' => $this->manager->username])
                ->expectsOutputToContain('This is odd.')->assertSuccessful();
            $this->artisan('ojs:import', ['tool' => 'notes', 'context' => 'physics', 'file' => "$directory/bad.txt"])
                ->expectsOutputToContain('Line 2: This is bad.')->assertExitCode(1);
            $this->artisan('ojs:import', ['tool' => 'notes', 'context' => 'physics', 'file' => "$directory/missing.txt"])->assertExitCode(2);
            $this->artisan('ojs:import', ['tool' => 'notes', 'context' => 'chemistry', 'file' => "$directory/good.txt"])->assertExitCode(2);

            $this->assertSame(1, $this->journal->sections()->count());
            $this->assertFileExists("$directory/good.txt");
            $this->assertSame(0, ToolRun::count());
        } finally {
            array_map(unlink(...), glob("$directory/*"));
            rmdir($directory);
        }
    }

    private function work(ToolRun $run): RunTool
    {
        $job = (new RunTool($run->fresh()))->withFakeQueueInteractions();
        app()->call([$job, 'handle']);

        return $job;
    }

    private function import(string $content)
    {
        $upload = $this->actingAs($this->manager)->post($this->url('uploads'), ['file' => UploadedFile::fake()->createWithContent('notes.txt', $content)], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');

        return $this->postJson($this->url('tools/notes/runs'), ['operation' => 'read', 'uploadId' => $upload])->assertStatus(202);
    }

    private function url(string $path): string
    {
        return "/api/v2/journals/physics/$path";
    }
}
