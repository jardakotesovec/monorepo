<?php

namespace App\Actions\Journals;

use App\Events\JournalAvailabilityChanged;
use App\Installation\JournalDefaults;
use App\Models\Journal;
use Illuminate\Support\Facades\DB;

final readonly class UpdateJournal
{
    public function __construct(private JournalDefaults $defaults) {}

    /** @param array<string, mixed> $changes a merge patch by attribute name */
    public function handle(Journal $journal, array $changes): void
    {
        $before = clone $journal;
        $journal->patch($changes);

        $isRenamed = $journal->isDirty('path', 'name');
        $isSwitched = $journal->isDirty('enabled');

        DB::transaction(function () use ($journal, $before, $isRenamed, $isSwitched) {
            $journal->save();

            if ($isRenamed) {
                $this->defaults->renewTexts($journal, $before);
            }

            if ($isSwitched) {
                JournalAvailabilityChanged::dispatch($journal);
            }
        });
    }
}
