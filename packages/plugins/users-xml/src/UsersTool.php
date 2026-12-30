<?php

namespace UsersXml;

use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use UsersXml\Export\ExportUsers;
use UsersXml\Import\ImportUsers;

/** Moves users with their roles between contexts, in the format of 3.6. */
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

    public function permission(): ContextPermission
    {
        return ContextPermission::ManageUsers;
    }

    public function operations(): array
    {
        return [app(ImportUsers::class), app(ExportUsers::class)];
    }
}
