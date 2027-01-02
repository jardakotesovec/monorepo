<?php

namespace Tests\Feature\ImportExport;

use Illuminate\Support\Facades\Storage;
use Pkp\Core\Actions\Contexts\CreateContext;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\ToolRun;
use Pkp\Core\Models\User;
use Pkp\Core\Testing\TitlesTool;
use Tests\TestCase;

/** That the import and export of the core works for a press. What it does in detail is tested with journals. */
final class ToolApiTest extends TestCase
{
    public function test_the_tools_of_a_press(): void
    {
        $this->assertSame(['native', 'onix', 'books-csv', 'users'], $this->as($this->manager)->getJson($this->url('tools'))->assertOk()->json('data.*.name'));
        $this->getJson($this->url('toolRuns'))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($this->url('tools/onix30'))->assertNotFound();
        $this->as($this->author)->getJson($this->url('tools'))->assertForbidden();
    }

    public function test_people_move_to_another_press(): void
    {
        $other = app(CreateContext::class)->handle(['path' => 'fern', 'name' => ['en' => 'Fern Press'], 'contact_name' => 'Office', 'contact_email' => 'office@example.org'], null);
        $file = tempnam(sys_get_temp_dir(), 'users');

        try {
            $this->artisan('omp:export', ['tool' => 'users', 'context' => 'moss', 'file' => $file])->assertSuccessful();
            User::query()->whereKeyNot($this->manager->id)->get()->each->delete();
            $this->artisan('omp:import', ['tool' => 'users', 'context' => 'fern', 'file' => $file])->assertSuccessful();
        } finally {
            unlink($file);
        }

        $this->assertSame('Ambrose Vexley', User::query()->firstWhere('username', 'vexley')->name());
        $this->assertSame('default.groups.name.author', User::query()->firstWhere('username', 'vexley')->memberships()->sole()->userGroup->name_locale_key);
        $this->assertSame($other->id, User::query()->firstWhere('username', 'vexley')->memberships()->sole()->userGroup->context_id);
    }

    public function test_a_tool_offers_the_submissions_by_the_stages_of_a_press(): void
    {
        app(Extensions::class)->add(ImportExportTool::class, TitlesTool::class);

        $this->as($this->manager)->getJson($this->url('tools/titles'))->assertOk()->assertJsonPath('data.operations.0.selects', 'submissions');
        $choices = $this->getJson($this->url('tools/titles/operations/export/choices'))->assertOk()
            ->assertJsonPath('data', [['id' => $this->submission->id, 'title' => 'On moss', 'note' => null]])
            ->assertJsonPath('filters.*.name', ['stages', 'daysInactive']);
        $this->assertSame(['submission', 'internalReview', 'review', 'copyediting', 'production', 'done'], array_column($choices->json('filters.0.options'), 'value'));

        Section::create(['press_id' => $this->press->id, 'path' => 'plants', 'seq' => 1, 'title' => ['en' => 'Plants']]);
        $this->getJson($this->url('tools/titles/operations/export/choices'))->assertOk()->assertJsonPath('filters.1.allLabel', 'All series');
    }

    public function test_an_export_gives_a_file(): void
    {
        app(Extensions::class)->add(ImportExportTool::class, TitlesTool::class);

        $run = $this->as($this->manager)->postJson($this->url('tools/titles/runs'), ['operation' => 'export', 'ids' => [$this->submission->id]])
            ->assertAccepted()->assertJsonPath('data.status', 'done')->json('data');

        $this->assertSame('On moss', $this->get($run['result']['url'])->assertOk()->streamedContent());
        Storage::disk('local')->assertExists("presses/{$this->press->id}/tools/{$run['id']}/result.txt");
        $this->as($this->editor)->getJson($this->url("toolRuns/{$run['id']}"))->assertForbidden();
    }

    public function test_the_commands(): void
    {
        app(Extensions::class)->add(ImportExportTool::class, TitlesTool::class);
        $file = tempnam(sys_get_temp_dir(), 'titles');

        try {
            $this->artisan('omp:tools', ['context' => 'moss'])->expectsOutputToContain('omp:export')->assertSuccessful();
            $this->artisan('omp:export', ['tool' => 'titles', 'context' => 'moss', 'file' => $file])->assertSuccessful();
            $this->assertSame('On moss', file_get_contents($file));
            $this->assertSame(0, ToolRun::count());
        } finally {
            unlink($file);
        }
    }
}
