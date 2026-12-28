<?php

namespace Tests\Feature\ImportExport;

use App\Access\JournalPermission;
use App\Enums\Role;
use App\Enums\ToolRunStatus;
use App\ImportExport\Runner;
use App\Installation\JournalDefaults;
use App\Models\Journal;
use App\Models\ToolRun;
use App\Models\User;
use DOMDocument;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** Lets a tool run in the journal "physics" and looks at the files that it writes. */
abstract class ToolTestCase extends TestCase
{
    use RefreshDatabase;

    protected Journal $journal;

    protected User $manager;

    protected string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        Http::preventStrayRequests();
        Mail::fake();
        $this->createSite();
        $this->journal = $this->newJournal('physics');
        $this->manager = $this->userWithRole(Role::Manager, $this->journal, ['permit_settings' => true]);
        $this->directory = sys_get_temp_dir().'/'.uniqid('ojs-tool-');
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), array_filter(glob("$this->directory/*"), is_file(...)));
        rmdir($this->directory);
        parent::tearDown();
    }

    protected function newJournal(string $path): Journal
    {
        $journal = Journal::factory()->create(['path' => $path, 'name' => ['en' => ucfirst($path)], 'supported_locales' => ['en', 'fr_CA'], 'supported_form_locales' => ['en', 'fr_CA']]);
        app(JournalDefaults::class)->create($journal);

        return $journal;
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  list<int>|null  $ids
     * @return array{string, ToolRun} the path of the file, and what the manager gets to see
     */
    protected function export(string $tool, string $operation, ?array $ids = null, array $options = [], bool $inConsole = false, ?User $as = null): array
    {
        $path = "$this->directory/".uniqid().'.xml';
        $run = ToolRun::factory()->for($this->journal)->create([
            'user_id' => $inConsole ? null : ($as ?? $this->manager)->id, 'tool' => $tool, 'operation' => $operation,
            'input' => ['ids' => $ids, 'options' => $options], 'result_name' => 'out.xml',
        ]);
        app(Runner::class)->handle($run, $inConsole, target: $path);

        return [$path, $run];
    }

    /** @param array<string, mixed> $options */
    protected function import(string $tool, string $path, ?Journal $journal = null, array $options = [], bool $inConsole = false): ToolRun
    {
        $journal === null || $this->manager->accessIn($journal)->has(JournalPermission::ImportExport) || $this->giveRole($this->manager, Role::Manager, $journal);
        $run = ToolRun::factory()->for($journal ?? $this->journal)->create([
            'user_id' => $this->manager->id, 'tool' => $tool, 'operation' => 'import',
            'input' => ['options' => $options], 'source_name' => 'in.xml',
        ]);
        app(Runner::class)->handle($run, $inConsole, source: $path);

        return $run;
    }

    protected function write(string $xml): string
    {
        file_put_contents($path = "$this->directory/".uniqid().'.xml', $xml);

        return $path;
    }

    protected function assertDone(ToolRun $run): void
    {
        $this->assertSame(ToolRunStatus::Done, $run->status, json_encode($run->report, JSON_PRETTY_PRINT));
    }

    /** @param list<string> $texts of the errors or warnings, in their order */
    protected function assertMessages(array $texts, ToolRun $run): void
    {
        $this->assertSame($texts, array_column($run->outcome()->messages(), 'text'));
    }

    protected function assertValid(string $path, string $schema): void
    {
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument;
        $document->load($path);
        $isValid = $document->schemaValidate(base_path($schema));
        $errors = array_map(fn ($error) => trim($error->message)." (line $error->line)", libxml_get_errors());
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $this->assertTrue($isValid, implode("\n", $errors));
    }
}
