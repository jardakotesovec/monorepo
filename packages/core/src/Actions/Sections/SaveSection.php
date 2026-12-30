<?php

namespace Pkp\Core\Actions\Sections;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Participants\SetAutomaticEditors;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Section;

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

    /** Without an active section nobody could submit anything, unless a submission needs none. Call it in the transaction. */
    public static function keepOneActive(Section $section): void
    {
        $context = $section->context()->getForeignKeyName();
        $active = Section::query()->active()->where($context, $section->getAttribute($context))->lockForUpdate()->pluck(Section::keyName());

        if (Section::isRequired() && $active->diff([$section->id])->isEmpty()) {
            throw new StateConflict('last_active_section', __('manager.sections.confirmDeactivateSection.error'));
        }
    }
}
