<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Support\CurrentContext;

/** @mixin UserGroup */
final class UserGroupResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            ...$this->fields(),
            'role' => $this->enum($this->role_id),
            'isDefault' => $this->is_default,
            // Then it cannot be deleted, because the history of the context names it.
            'isInUse' => (bool) $this->resource->getAttribute('memberships_exists'),
            'permitSelfRegistration' => $this->permit_self_registration,
            'permitMetadataEdit' => $this->permit_metadata_edit,
            'permitSettings' => $this->permit_settings,
            'isOnMasthead' => $this->masthead,
            'receivesBulkEmail' => ! in_array($this->id, app(CurrentContext::class)->get()->disable_bulk_email_user_groups ?? [], true),
            'stages' => $this->workflowStages()->map($this->enum(...)),
            ...$this->can(),
        ];
    }
}
