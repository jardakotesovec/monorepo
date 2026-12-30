<?php

use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage as Stage;

/*
| The user groups of a new server. The names come from the messages
| default.groups.name.*, default.groups.plural.* and default.groups.abbrev.*.
|
| The first group is given to the person who creates the server.
*/

return [
    'manager' => ['role_id' => Role::Manager, 'permit_metadata_edit' => true, 'permit_settings' => true, 'stages' => [Stage::Production]],
    'sectionEditor' => ['role_id' => Role::SectionEditor, 'permit_metadata_edit' => true, 'masthead' => true, 'stages' => [Stage::Production]],
    'author' => ['role_id' => Role::Author, 'permit_metadata_edit' => true, 'permit_self_registration' => true, 'stages' => [Stage::Production]],
    'reader' => ['role_id' => Role::Reader, 'permit_self_registration' => true],
    'editorialBoardMember' => ['role_id' => Role::Assistant, 'masthead' => true],
];
