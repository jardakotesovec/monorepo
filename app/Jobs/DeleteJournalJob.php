<?php

namespace App\Jobs;

use App\Actions\Journals\DeleteJournal;
use App\Models\Journal;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

final class DeleteJournalJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public bool $deleteWhenMissingModels = true;

    public function __construct(private readonly Journal $journal) {}

    public function handle(DeleteJournal $delete): void
    {
        $delete->handle($this->journal);
    }

    /** It is all still there, only offline. An administrator can try again. */
    public function failed(Throwable $exception): void
    {
        $this->journal->fill(['is_being_deleted' => false])->save();
    }
}
