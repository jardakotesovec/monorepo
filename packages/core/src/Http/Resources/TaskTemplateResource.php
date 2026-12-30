<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\EditorialTaskTemplate;

/** @mixin EditorialTaskTemplate */
final class TaskTemplateResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->enum($this->type),
            'stage' => $this->enum($this->stage_id),
            ...$this->fields(),
            'dueInterval' => $this->enum($this->due_interval),
            // Made by itself when a submission reaches the stage.
            'isAddedAutomatically' => $this->include,
            /** @var list<int>|null Null: everybody can use it. */
            'userGroupIds' => $this->restrict_to_user_groups ? $this->userGroups->pluck('user_group_id') : null,
            ...$this->can(),
        ];
    }
}
