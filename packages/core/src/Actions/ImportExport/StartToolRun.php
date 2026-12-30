<?php

namespace Pkp\Core\Actions\ImportExport;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Files\Uploads;
use Pkp\Core\ImportExport\Export;
use Pkp\Core\ImportExport\Operation;
use Pkp\Core\ImportExport\Runner;
use Pkp\Core\Jobs\RunTool;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\ToolRun;
use Pkp\Core\Models\User;

/** Puts an import or export into the queue. */
final readonly class StartToolRun
{
    public function __construct(#[Storage('local')] private Filesystem $disk, private Uploads $uploads) {}

    /**
     * @param  TemporaryFile|null  $upload  the file to import
     * @param  list<int>|null  $ids  what to export, null for everything
     * @param  array<string, mixed>  $options  by the names of Operation::options()
     */
    public function handle(Context $context, User $user, ImportExportTool $tool, Operation $operation, ?TemporaryFile $upload = null, ?array $ids = null, array $options = []): ToolRun
    {
        return DB::transaction(function () use ($context, $user, $tool, $operation, $upload, $ids, $options) {
            $run = ToolRun::create([
                'context_id' => $context->id,
                'user_id' => $user->id,
                'tool' => $tool->name(),
                'operation' => $operation->name(),
                'input' => ['ids' => $ids, 'options' => $options, 'locale' => app()->getLocale()],
                'source_name' => $upload?->original_file_name,
                'result_name' => $operation instanceof Export ? Runner::fileName($context, $tool->name(), $operation) : null,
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
