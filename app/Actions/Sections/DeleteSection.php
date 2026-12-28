<?php

namespace App\Actions\Sections;

use App\Exceptions\StateConflict;
use App\Models\Section;
use Illuminate\Support\Facades\DB;

/** Only while nothing was submitted to it. */
final readonly class DeleteSection
{
    public function handle(Section $section): void
    {
        DB::transaction(function () use ($section) {
            SaveSection::keepOneActive($section);

            if ($section->publications()->exists()) {
                throw new StateConflict('section_in_use', __('manager.sections.alertDelete'));
            }

            $section->automaticAssignments()->delete();
            $section->delete();
        });
    }
}
