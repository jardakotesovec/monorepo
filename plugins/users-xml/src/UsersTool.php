<?php

namespace UsersXml;

use App\Access\JournalPermission;
use App\Extensions\Contracts\ImportExportTool;
use UsersXml\Export\ExportUsers;
use UsersXml\Import\ImportUsers;

/** Moves users with their roles between journals, in the format of OJS 3.6. */
final class UsersTool implements ImportExportTool
{
    /** Of all its elements. */
    public const string NAMESPACE = 'http://pkp.sfu.ca';

    public function name(): string
    {
        return 'users';
    }

    public function title(): string
    {
        return __('plugins.importexport.users.displayName');
    }

    public function description(): string
    {
        return __('plugins.importexport.users.description');
    }

    public function permission(): JournalPermission
    {
        return JournalPermission::ManageUsers;
    }

    public function operations(): array
    {
        return [app(ImportUsers::class), app(ExportUsers::class)];
    }
}
