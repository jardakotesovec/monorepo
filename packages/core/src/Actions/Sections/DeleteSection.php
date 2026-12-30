<?php

namespace Pkp\Core\Actions\Sections;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Section;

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
