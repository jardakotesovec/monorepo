<?php

namespace Pkp\Core\Actions\Participants;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Section;

/** Says who gets every new submission of a section or category. See AssignAutomatically for what follows from it. */
final readonly class SetAutomaticEditors
{
    /** @param list<array{userId: int, userGroupId: int}> $editors all of them */
    public function handle(Section|Category $area, array $editors): void
    {
        DB::transaction(function () use ($area, $editors) {
            $area->automaticAssignments()->delete();
            $area->automaticAssignments()->createMany(array_map(fn (array $editor) => [
                'context_id' => $area->context->id,
                'user_id' => $editor['userId'],
                'user_group_id' => $editor['userGroupId'],
            ], $editors));
        });
    }
}
