<?php

namespace App\Http\Resources;

use App\Models\EmailTemplate;
use Illuminate\Http\Request;

/** @mixin EmailTemplate */
final class EmailTemplateResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return [
            'key' => $this->email_key,
            // The email that this is an additional text for.
            'alternateTo' => $this->alternate_to,
            /** @var bool The journal has changed the installed text or added this one. */
            'isCustomized' => $this->resource->exists,
            'name' => $this->text('name'),
            'subject' => $this->text('subject'),
            'body' => $this->text('body'),
            /** @var list<int>|null Null: everybody who can use templates. */
            'userGroupIds' => $this->restrict_to_user_groups ? $this->userGroups->pluck('user_group_id') : null,
            ...$this->can(),
        ];
    }
}
