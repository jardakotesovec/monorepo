<?php

namespace Pkp\Core\Console\Commands;

use Pkp\Core\Jobs\UpdateSearchIndex;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;

final class RebuildSearchIndex extends ApplicationCommand
{
    protected $signature = 'app:search:rebuild {context? : Its path, if only the works of one are to be read}';

    protected $description = 'Read all works again for the search, e.g. after a program for PDF files was set up';

    public function handle(): int
    {
        $path = $this->argument('context');
        $context = $path === null ? null : Context::query()->firstWhere('path', $path);

        if ($path !== null && $context === null) {
            $this->error("There is nothing with the path [$path].");

            return self::INVALID;
        }

        $count = 0;
        // Works stay in the index until they are replaced. Those that are not published are removed.
        Submission::query()->toBase()
            ->when($context, fn ($query) => $query->where('context_id', $context->id))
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
