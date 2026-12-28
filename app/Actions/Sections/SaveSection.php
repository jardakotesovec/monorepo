<?php

namespace App\Actions\Sections;

use App\Actions\Participants\SetAutomaticEditors;
use App\Exceptions\StateConflict;
use App\Models\Section;
use Illuminate\Support\Facades\DB;

final readonly class SaveSection
{
    public function __construct(private SetAutomaticEditors $setEditors) {}

    /**
     * @param  array<string, mixed>  $changes  by attribute name; localized values are merged
     * @param  list<array{userId: int, userGroupId: int}>|null  $editors  who gets the submissions; null to leave it
     */
    public function handle(Section $section, array $changes, ?array $editors): Section
    {
        return DB::transaction(function () use ($section, $changes, $editors) {
            $section->patch($changes);

            if ($section->is_inactive && $section->exists && $section->isDirty('is_inactive')) {
                self::keepOneActive($section);
            }

            $section->save();

            if ($editors !== null) {
                $this->setEditors->handle($section, $editors);
            }

            return $section;
        });
    }

    /** Without an active section nobody could submit anything. Call it in the transaction. */
    public static function keepOneActive(Section $section): void
    {
        $active = Section::query()->active()->where('journal_id', $section->journal_id)->lockForUpdate()->pluck('section_id');

        if ($active->diff([$section->id])->isEmpty()) {
            throw new StateConflict('last_active_section', __('manager.sections.confirmDeactivateSection.error'));
        }
    }
}
