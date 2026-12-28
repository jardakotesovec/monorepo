<?php

namespace UsersXml\Export;

use App\Fields\Field;
use App\ImportExport\Export;
use App\ImportExport\Run;
use App\ImportExport\Selection;
use App\Models\Journal;
use App\Models\User;
use App\Models\UserGroup;
use App\Models\UserGroupMembership;
use App\Xml\XmlBuilder;
use UsersXml\UsersTool;

final class ExportUsers extends Export
{
    public function __construct(private readonly UserWriter $writer) {}

    public function name(): string
    {
        return 'users';
    }

    public function title(): string
    {
        return __('plugins.importexport.users.export.exportUsers');
    }

    public function description(): string
    {
        return __('plugins.importexport.users.export.description');
    }

    /**
     * An account is good for the whole site, so what lets people into it is
     * nothing for the managers of one journal.
     */
    public function options(Journal $journal, ?User $user): array
    {
        return $user === null || $user->isSiteAdmin()
            ? [Field::boolean('confidential')->default(false)
                ->label('plugins.importexport.users.export.confidential')
                ->description('plugins.importexport.users.export.confidential.description')]
            : [];
    }

    public function selects(): Selection
    {
        return Selection::Users;
    }

    public function extension(): string
    {
        return 'xml';
    }

    public function run(Run $run): void
    {
        $isConfidential = $this->options($run->journal, $run->inConsole ? null : $run->user) !== [] && $run->option('confidential');
        $total = $run->selection()->reorder()->count();
        $groups = $run->journal->userGroups()->with('stages')->orderBy('user_group_id')->get();

        $xml = XmlBuilder::toFile($run->target())->open('PKPUsers', [
            'xmlns' => UsersTool::NAMESPACE,
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation' => UsersTool::NAMESPACE.' pkp-users.xsd',
        ]);

        $xml->open('user_groups');
        $groups->each(fn (UserGroup $group) => $this->writer->group($xml, $group));
        $xml->close()->open('users');

        $run->selection()->reorder()
            ->with(['termRows', 'memberships' => fn ($memberships) => $memberships
                ->whereIn('user_group_id', $groups->modelKeys())
                ->orderBy('user_user_group_id')])
            ->lazyById(200, 'user_id')
            ->each(function (User $user, int $done) use ($xml, $run, $groups, $isConfidential, $total) {
                $user->memberships->each(fn (UserGroupMembership $role) => $role->setRelation('userGroup', $groups->find($role->user_group_id)));
                $this->writer->user($xml, $user, $run->journal, $isConfidential);
                $run->report->item(__('manager.users'), $user->name(), $user->id);
                $run->progress($done + 1, $total);
            });

        $xml->close()->close()->finish();
    }
}
