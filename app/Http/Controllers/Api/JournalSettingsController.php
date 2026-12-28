<?php

namespace App\Http\Controllers\Api;

use App\Actions\Journals\UpdateJournal;
use App\Enums\JournalSettingsGroup;
use App\Files\WebsiteFiles;
use App\Http\Requests\UpdateJournalSettingsRequest;
use App\Http\Resources\JournalSettingsResource;
use App\Models\Journal;
use Illuminate\Support\Facades\DB;

/** The settings of a journal in groups: masthead, contact, review … */
final class JournalSettingsController
{
    public function show(Journal $journal, JournalSettingsGroup $group): JournalSettingsResource
    {
        return new JournalSettingsResource($journal, $group);
    }

    public function update(
        UpdateJournalSettingsRequest $request,
        Journal $journal,
        JournalSettingsGroup $group,
        UpdateJournal $update,
        WebsiteFiles $files,
    ): JournalSettingsResource {
        DB::transaction(fn () => $update->handle($journal, $files->take($journal, $request->changes(), $request->user())));

        return new JournalSettingsResource($journal, $group);
    }
}
