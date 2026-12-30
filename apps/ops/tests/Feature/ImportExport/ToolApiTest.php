<?php

namespace Tests\Feature\ImportExport;

use Illuminate\Support\Facades\Storage;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\ToolRun;
use Pkp\Core\Testing\TitlesTool;
use Tests\TestCase;

/** That the import and export of the core works for a server. What it does in detail is tested with journals. */
final class ToolApiTest extends TestCase
{
    public function test_a_new_server_has_the_native_format(): void
    {
        $this->as($this->manager)->getJson($this->url('tools'))->assertOk()
            ->assertJsonPath('data.*.name', ['native'])
            ->assertJsonPath('data.0.operations.*.name', ['import', 'preprints']);
        $this->getJson($this->url('toolRuns'))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($this->url('tools/users'))->assertNotFound();
        $this->as($this->author)->getJson($this->url('tools'))->assertForbidden();
    }

    public function test_a_tool_offers_the_submissions_by_the_stages_of_a_server(): void
    {
        app(Extensions::class)->add(ImportExportTool::class, TitlesTool::class);

        $this->as($this->manager)->getJson($this->url('tools/titles'))->assertOk()->assertJsonPath('data.operations.0.selects', 'submissions');
        $choices = $this->getJson($this->url('tools/titles/operations/export/choices'))->assertOk()
            ->assertJsonPath('data', [['id' => $this->submission->id, 'title' => 'On moss', 'note' => null]])
            ->assertJsonPath('filters.1.allLabel', 'All sections');
        $this->assertSame(['production', 'done'], array_column($choices->json('filters.0.options'), 'value'));
    }

    public function test_an_export_gives_a_file(): void
    {
        app(Extensions::class)->add(ImportExportTool::class, TitlesTool::class);

        $run = $this->as($this->manager)->postJson($this->url('tools/titles/runs'), ['operation' => 'export', 'ids' => [$this->submission->id]])
            ->assertAccepted()->assertJsonPath('data.status', 'done')->json('data');

        $this->assertSame('On moss', $this->get($run['result']['url'])->assertOk()->streamedContent());
        Storage::disk('local')->assertExists("contexts/{$this->server->id}/tools/{$run['id']}/result.txt");
        $this->as($this->editor)->getJson($this->url("toolRuns/{$run['id']}"))->assertForbidden();
    }

    public function test_the_commands(): void
    {
        app(Extensions::class)->add(ImportExportTool::class, TitlesTool::class);
        $file = tempnam(sys_get_temp_dir(), 'titles');

        try {
            $this->artisan('ops:tools', ['context' => 'moss'])->expectsOutputToContain('ops:export')->assertSuccessful();
            $this->artisan('ops:export', ['tool' => 'titles', 'context' => 'moss', 'file' => $file])->assertSuccessful();
            $this->assertSame('On moss', file_get_contents($file));
            $this->assertSame(0, ToolRun::count());
        } finally {
            unlink($file);
        }
    }
}
