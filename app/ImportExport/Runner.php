<?php

namespace App\ImportExport;

use App\Enums\ToolRunStatus;
use App\Models\Journal;
use App\Models\ToolRun;
use App\Support\CurrentJournal;
use Closure;
use Illuminate\Auth\AuthManager;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Localizable;
use Throwable;

/** Lets a tool do its work and notes how it ended. Used by the queue and by the commands. */
final readonly class Runner
{
    use Localizable;

    public function __construct(
        private Tools $tools,
        private Progress $progress,
        private CurrentJournal $current,
        private AuthManager $auth,
        #[Storage('local')] private FilesystemAdapter $disk,
    ) {}

    /** Whether something else is imported into the journal at the moment. Two at once could create the same section twice. */
    private function isBusy(ToolRun $run): bool
    {
        return $run->source_name !== null && ToolRun::query()
            ->where('journal_id', $run->journal_id)
            ->where('status', ToolRunStatus::Running)
            ->whereNotNull('source_name')
            ->whereKeyNot($run->id)
            ->get()
            ->contains(fn (ToolRun $other) => $this->progress->of($other) !== null);
    }

    /**
     * @param  string|null  $source  the file to import, if it is not the one that was uploaded
     * @param  string|null  $target  where to write the file, if it is not for a download
     * @param  Closure(int, int|null): void|null  $onProgress
     * @return bool false if it did not begin, because another worker is on it or something else is imported into the journal
     */
    public function handle(ToolRun $run, bool $inConsole = false, ?string $source = null, ?string $target = null, ?Closure $onProgress = null): bool
    {
        if (! $this->begin($run)) {
            return false;
        }

        $journal = $run->journal;

        // What is done is noted under the name of the person who asked for it.
        $isSignedIn = $run->user === null || $this->auth->guard()->hasUser();
        $isSignedIn || $this->auth->guard()->setUser($run->user);

        try {
            $this->current->run($journal, fn () => $this->withLocale(
                $run->locale(),
                fn () => $this->run($run, $journal, $inConsole, $source, $target, $onProgress),
            ));
        } finally {
            $isSignedIn || $this->auth->guard()->forgetUser();

            // Another worker that took over still needs the files.
            if (ToolRun::query()->whereKey($run->id)->where('starts', '>', $run->starts)->doesntExist()) {
                $this->disk->deleteDirectory("{$run->directory()}/temporary");
                $this->disk->delete($run->sourcePath());
                $this->progress->forget($run);
            }
        }

        return true;
    }

    /** Behind a lock, so that two workers do not both find that nobody is there. */
    private function begin(ToolRun $run): bool
    {
        return (bool) Cache::lock("tool-runs:$run->journal_id", 30)->get(function () use ($run) {
            if ($this->progress->of($run) !== null || $this->isBusy($run)) {
                return false;
            }

            // Not if it was finished since it was read.
            $hasBegun = ToolRun::query()->whereKey($run->id)
                ->where('starts', $run->starts)
                ->whereIn('status', [ToolRunStatus::Waiting, ToolRunStatus::Running])
                ->update(['status' => ToolRunStatus::Running, 'starts' => $run->starts + 1, 'date_started' => now()]) === 1;

            if ($hasBegun) {
                $this->progress->set($run, 0, null);
                $run->refresh();
            }

            return $hasBegun;
        });
    }

    private function run(ToolRun $run, Journal $journal, bool $inConsole, ?string $source, ?string $target, ?Closure $onProgress): void
    {
        $report = new Report;

        try {
            $tool = $this->tools->find($run->tool);
            $operation = $tool === null ? null : $this->tools->operation($tool, $run->operation);

            if ($operation === null) {
                throw new RunFailed(__('manager.importExport.error.toolMissing'));
            }

            // It may have waited for a long time.
            if (! $inConsole && ($run->user === null || $run->user->disabled || $run->user->cannot('create', [ToolRun::class, $journal, $tool]))) {
                throw new RunFailed(__('manager.importExport.error.notAllowed'));
            }

            if ($operation instanceof Export) {
                $target ??= $this->disk->path($run->resultPath());
                File::ensureDirectoryExists(dirname($target));
            }

            $context = new Run(
                journal: $journal,
                user: $run->user,
                report: $report,
                inConsole: $inConsole,
                options: $this->options($operation, $run, $inConsole),
                selection: $operation instanceof Export ? $operation->selects() : null,
                ids: $run->input['ids'] ?? null,
                source: $operation instanceof Import ? $source ?? $this->disk->path($run->sourcePath()) : null,
                target: $operation instanceof Export ? $target : null,
                directory: $this->disk->path("{$run->directory()}/temporary"),
                onProgress: function (int $done, ?int $total) use ($run, $onProgress) {
                    $this->progress->set($run, $done, $total);
                    $onProgress?->__invoke($done, $total);
                },
            );

            $work = function () use ($operation, $context, $run, $report) {
                $operation->run($context);

                if ($report->hasErrors()) {
                    throw new RunFailed;
                }

                // Together with what was imported, so that it cannot be imported again if the worker stops now.
                $this->finish($run, ToolRunStatus::Done, $report) || throw new TakenOver;
            };

            $operation instanceof Import && $operation->isAllOrNothing() ? DB::transaction($work) : $work();
        } catch (TakenOver) {
            // The import is rolled back. The other worker reports how it ended.
        } catch (Throwable $exception) {
            if ($exception instanceof RunFailed) {
                $exception->getMessage() === '' || $report->error($exception->getMessage());
            } else {
                report($exception);
                $report->error(__('manager.importExport.error.unexpected'));
            }

            if (! isset($operation) || ! $operation instanceof Import || $operation->isAllOrNothing()) {
                $report->forgetItems();
            }

            if ($this->finish($run, ToolRunStatus::Failed, $report) && $target !== null) {
                File::delete($target);
            }
        }
    }

    /** It was started several times and never got to the end, e.g. because the server ran out of memory. */
    public function giveUp(ToolRun $run): void
    {
        $report = new Report;
        $report->error($this->withLocale(
            $run->locale(),
            fn () => __('manager.importExport.error.stopped'),
        ));

        if ($this->finish($run, ToolRunStatus::Failed, $report)) {
            $this->disk->deleteDirectory($run->directory());
            $this->progress->forget($run);
        }
    }

    /** @return array<string, mixed> by name, with the defaults */
    private function options(Operation $operation, ToolRun $run, bool $inConsole): array
    {
        $options = [];

        foreach ($operation->options($run->journal, $inConsole ? null : $run->user) as $field) {
            $options[$field->name] = $run->input['options'][$field->name] ?? $field->default;
        }

        return $options;
    }

    /** @return bool false if nothing was heard of this worker for so long that another one took over */
    private function finish(ToolRun $run, ToolRunStatus $status, Report $report): bool
    {
        // After a rollback the model believes that it is saved already.
        $isMine = ToolRun::query()->whereKey($run->id)->where('starts', $run->starts)->update([
            'status' => $status,
            'report' => json_encode($report, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR),
            'date_finished' => now(),
        ]) === 1;

        if ($isMine) {
            $run->refresh();
        }

        return $isMine;
    }

    /** "myjournal-native-issues-20261223-1405.xml" */
    public static function fileName(Journal $journal, string $tool, Export $operation): string
    {
        return Str::slug("$journal->path $tool {$operation->name()} ").'-'.now()->format('Ymd-Hi').'.'.$operation->extension();
    }
}
