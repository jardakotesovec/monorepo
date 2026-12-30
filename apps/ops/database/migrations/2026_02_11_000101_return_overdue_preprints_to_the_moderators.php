<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Upgrade\OldContexts;

/**
 * In version 3 a preprint with a date in the future was never posted by itself. Those whose date has passed would all go
 * online at once now, perhaps years later. Instead they go back to the moderators, who decide again. Those with a date to
 * come still wait for it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! OldContexts::exist()) {
            return;
        }

        $overdue = DB::table('publications')
            ->where('status', PublicationStatus::Scheduled->value)
            ->where(fn ($query) => $query->whereNull('date_published')->orWhere('date_published', '<=', today()->toDateString()))
            ->orderBy('publication_id')
            ->pluck('submission_id', 'publication_id');

        DB::transaction(function () use ($overdue) {
            foreach ($overdue->chunk(500) as $chunk) {
                DB::table('publications')->whereIn('publication_id', $chunk->keys())->update(['status' => PublicationStatus::Queued->value]);
                DB::table('submissions')
                    ->whereIn('submission_id', $chunk->values())
                    ->where('status', SubmissionStatus::Scheduled->value)
                    ->whereNotExists(fn ($query) => $query->from('publications')
                        ->whereColumn('publications.submission_id', 'submissions.submission_id')
                        ->whereIn('publications.status', [PublicationStatus::Scheduled->value, PublicationStatus::Published->value]))
                    ->update(['status' => SubmissionStatus::Queued->value]);
            }
        });

        if ($overdue->isNotEmpty()) {
            $submissions = $overdue->values()->unique()->values();
            Log::warning("{$submissions->count()} preprints were scheduled for a date that has passed, but never posted. They wait for a moderator again: submissions {$submissions->implode(', ')}.");
        }
    }
};
