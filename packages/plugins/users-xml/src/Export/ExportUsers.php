<?php

namespace UsersXml\Export;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Fields\Field;
use Pkp\Core\ImportExport\CommonSelection;
use Pkp\Core\ImportExport\Export;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\Selection;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Xml\XmlBuilder;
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
     * nothing for the managers of one context.
     */
    public function options(Context $context, ?User $user): array
    {
        return $user === null || $user->isSiteAdmin()
            ? [Field::boolean('confidential')->default(false)
                ->label('plugins.importexport.users.export.confidential')
                ->description('plugins.importexport.users.export.confidential.description')]
            : [];
    }

    public function selects(): Selection
    {
        return CommonSelection::Users;
    }

    public function extension(): string
    {
        return 'xml';
    }

    public function run(Run $run): void
    {
        $isConfidential = $this->options($run->context, $run->inConsole ? null : $run->user) !== [] && $run->option('confidential');
        /** @var Builder<User> $users */
        $users = $run->selection()->reorder();
        $total = $users->count();
        $groups = $run->context->userGroups()->with('stages')->orderBy('user_group_id')->get();

        $xml = XmlBuilder::toFile($run->target())->open('PKPUsers', [
            'xmlns' => UsersTool::NAMESPACE,
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation' => UsersTool::NAMESPACE.' pkp-users.xsd',
        ]);

        $xml->open('user_groups');
        $groups->each(fn (UserGroup $group) => $this->writer->group($xml, $group));
        $xml->close()->open('users');

        $users
            ->with(['termRows', 'memberships' => fn ($memberships) => $memberships
                ->whereIn('user_group_id', $groups->modelKeys())
                ->orderBy('user_user_group_id')])
            ->lazyById(200, 'user_id')
            ->each(function (User $user, int $done) use ($xml, $run, $groups, $isConfidential, $total) {
                $user->memberships->each(fn (UserGroupMembership $role) => $role->setRelation('userGroup', $groups->find($role->user_group_id)));
                $this->writer->user($xml, $user, $run->context, $isConfidential);
                $run->report->item(__('manager.users'), $user->name(), $user->id);
                $run->progress($done + 1, $total);
            });

        $xml->close()->close()->finish();
    }
}
