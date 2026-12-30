<?php

namespace Pkp\Core\Context;

use Pkp\Core\Models\Context;

/**
 * The settings of a context as people look for them, and as the API offers them: `/settings/{group}`. Begin with CommonSettings
 * and add what only this application has. Not here: languages, the theme and what else has an address of its own.
 */
interface SettingsGroups
{
    /** @return array<string, list<string>> the names of the fields by group. Each field is in one group only */
    public function fields(): array;

    /**
     * What a form needs beside the values, such as what there is to choose from, by name in the API.
     *
     * @return array<string, mixed>
     */
    public function choices(string $group, Context $context): array;
}
