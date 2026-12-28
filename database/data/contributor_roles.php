<?php

use App\Enums\ContributorRoleType as Type;

/* The roles of contributors in a new journal: key of the name => meaning. */

return [
    'default.groups.name.author' => Type::Author,
    'default.groups.name.translator' => Type::Translator,
];
