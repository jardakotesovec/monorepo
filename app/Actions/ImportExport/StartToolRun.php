<?php

namespace App\Actions\ImportExport;

use App\Extensions\Contracts\ImportExportTool;
use App\Files\Uploads;
use App\ImportExport\Export;
use App\ImportExport\Operation;
use App\ImportExport\Runner;
use App\Jobs\RunTool;
use App\Models\Journal;
use App\Models\TemporaryFile;
use App\Models\ToolRun;
use App\Models\User;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;

/** Puts an import or export into the queue. */
final readonly class StartToolRun
{
    public function __construct(#[Storage('local')] private Filesystem $disk, private Uploads $uploads) {}

    /**
     * @param  TemporaryFile|null  $upload  the file to import
     * @param  list<int>|null  $ids  what to export, null for everything
     * @param  array<string, mixed>  $options  by the names of Operation::options()
     */
    public function handle(Journal $journal, User $user, ImportExportTool $tool, Operation $operation, ?TemporaryFile $upload = null, ?array $ids = null, array $options = []): ToolRun
    {
        return DB::transaction(function () use ($journal, $user, $tool, $operation, $upload, $ids, $options) {
            $run = ToolRun::create([
                'journal_id' => $journal->id,
                'user_id' => $user->id,
                'tool' => $tool->name(),
                'operation' => $operation->name(),
                'input' => ['ids' => $ids, 'options' => $options, 'locale' => app()->getLocale()],
                'source_name' => $upload?->original_file_name,
                'result_name' => $operation instanceof Export ? Runner::fileName($journal, $tool->name(), $operation) : null,
            ]);

            if ($upload !== null) {
                DB::afterRollBack(fn () => $this->disk->deleteDirectory($run->directory()));
                $this->uploads->moveTo($upload, $this->disk, $run->sourcePath());
            }

            RunTool::dispatch($run);

            return $run;
        });
    }
}
