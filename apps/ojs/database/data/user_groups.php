<?php

use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage as Stage;

/*
| The user groups of a new journal. The names come from the messages
| default.groups.name.*, default.groups.plural.* and default.groups.abbrev.*.
|
| The first group is given to the person who creates the journal.
*/

return [
    'manager' => ['role_id' => Role::Manager, 'permit_metadata_edit' => true, 'permit_settings' => true, 'stages' => Stage::configurable()],
    'editor' => ['role_id' => Role::Manager, 'permit_metadata_edit' => true, 'permit_settings' => true, 'masthead' => true, 'stages' => Stage::configurable()],
    'productionEditor' => ['role_id' => Role::Manager, 'permit_metadata_edit' => true, 'permit_settings' => true, 'stages' => [Stage::Copyediting, Stage::Production]],

    'sectionEditor' => ['role_id' => Role::SectionEditor, 'permit_metadata_edit' => true, 'masthead' => true, 'stages' => Stage::configurable()],
    'guestEditor' => ['role_id' => Role::SectionEditor, 'stages' => Stage::configurable()],

    'copyeditor' => ['role_id' => Role::Assistant, 'stages' => [Stage::Copyediting]],
    'designer' => ['role_id' => Role::Assistant, 'stages' => [Stage::Production]],
    'funding' => ['role_id' => Role::Assistant, 'stages' => [Stage::Submission, Stage::Review]],
    'indexer' => ['role_id' => Role::Assistant, 'stages' => [Stage::Production]],
    'layoutEditor' => ['role_id' => Role::Assistant, 'stages' => [Stage::Production]],
    'marketing' => ['role_id' => Role::Assistant, 'stages' => [Stage::Copyediting]],
    'proofreader' => ['role_id' => Role::Assistant, 'stages' => [Stage::Production]],

    'author' => ['role_id' => Role::Author, 'permit_self_registration' => true, 'stages' => Stage::configurable()],
    'translator' => ['role_id' => Role::Author, 'stages' => Stage::configurable()],

    'externalReviewer' => ['role_id' => Role::Reviewer, 'permit_self_registration' => true, 'masthead' => true, 'stages' => [Stage::Review]],

    'reader' => ['role_id' => Role::Reader, 'permit_self_registration' => true],
    'subscriptionManager' => ['role_id' => Role::SubscriptionManager],
    'editorialBoardMember' => ['role_id' => Role::Assistant, 'masthead' => true],
];
