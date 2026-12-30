<?php

use Pkp\Core\Enums\ContributorRoleType as Type;

/* The roles of contributors in a new press: key of the name => meaning. */

return [
    'default.groups.name.author' => Type::Author,
    'default.groups.name.translator' => Type::Translator,
    'default.groups.name.chapterAuthor' => Type::Author,
    'default.groups.name.volumeEditor' => Type::Editor,
];
