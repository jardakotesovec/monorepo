<?php

namespace App\Console\Commands;

use App\Jobs\UpdateSearchIndex;
use App\Models\Journal;
use App\Models\Submission;
use Illuminate\Console\Command;

final class RebuildSearchIndex extends Command
{
    protected $signature = 'ojs:search:rebuild {journal? : Path of the journal, all of them otherwise}';

    protected $description = 'Read all articles again for the search, e.g. after a program for PDF files was set up';

    public function handle(): int
    {
        $path = $this->argument('journal');
        $journal = $path === null ? null : Journal::query()->firstWhere('path', $path);

        if ($path !== null && $journal === null) {
            $this->error("There is no journal with the path [$path].");

            return self::INVALID;
        }

        $count = 0;
        // Articles stay in the index until they are replaced. Those that are not published are removed.
        Submission::query()->toBase()
            ->when($journal, fn ($query) => $query->where('context_id', $journal->id))
            ->select('submission_id')
            ->chunkById(1000, function ($submissions) use (&$count) {
                foreach ($submissions as $submission) {
                    UpdateSearchIndex::dispatch($submission->submission_id);
                    $count++;
                }
            }, 'submission_id');

        $this->info("$count submissions to read, by the jobs in the queue.");

        return self::SUCCESS;
    }
}
