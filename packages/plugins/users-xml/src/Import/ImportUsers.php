<?php

namespace UsersXml\Import;

use Illuminate\Support\Facades\DB;
use Pkp\Core\ImportExport\Import;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\RunFailed;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\ImportExport\Xml\RecordReader;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Site;
use Throwable;
use UsersXml\UsersTool;

/**
 * Reads a file with users, of OJS 3.3 to 3.6. Whoever has an account already
 * keeps it as it is and only gets the roles.
 */
final class ImportUsers extends Import
{
    public function __construct(private readonly Accounts $accounts, private readonly Roles $roles) {}

    public function name(): string
    {
        return 'import';
    }

    public function title(): string
    {
        return __('plugins.importexport.users.import.importUsers');
    }

    public function description(): string
    {
        return __('plugins.importexport.users.import.description');
    }

    public function accepts(): array
    {
        return ['xml'];
    }

    /** Each user is complete, and has everything already if the file is read again. */
    public function isAllOrNothing(): bool
    {
        return false;
    }

    public function run(Run $run): void
    {
        $session = new Session($run);
        $reader = new RecordReader(
            $run->source(),
            UsersTool::NAMESPACE,
            roots: ['PKPUsers', 'users', 'user'],
            containers: ['PKPUsers', 'user_groups', 'users'],
            directory: $run->temporaryDirectory(),
            large: [],
            languages: Languages::renamed(Site::current()->locales()),
        );

        foreach ($reader->read() as $part) {
            if ($part instanceof Element && $part->name === 'user_group') {
                $session->describedGroups[] = $part;
            } elseif ($part instanceof Element && $part->name === 'user') {
                $this->take($part, $session);
            }

            $run->progress($reader->percentRead(), 100);
        }

        $this->summarize($session, $run);
    }

    /** A user that cannot be imported does not keep the others away. */
    private function take(Element $element, Session $session): void
    {
        $session->isEmpty = false;
        $session->place = __('plugins.importexport.users.line', [
            'user' => $element->text('username') ?? $element->text('email') ?? '?',
            'line' => $element->line,
        ]);

        try {
            DB::transaction(function () use ($element, $session) {
                $account = $this->accounts->findOrCreate($element, $session);

                if ($account !== null) {
                    $this->roles->give($element, $account, $session);
                    $session->taken($account);
                }
            });
        } catch (Throwable $exception) {
            report($exception);
            $session->loadGroups();
            $session->warning('plugins.importexport.users.import.error.notImported');
        }
    }

    private function summarize(Session $session, Run $run): void
    {
        if ($session->isEmpty) {
            throw new RunFailed(__('plugins.importexport.users.import.error.empty'));
        }

        $session->place = null;

        foreach (array_intersect_key($session->newGroups, $session->groups->keyBy('user_group_id')->all()) as $id => $name) {
            $run->report->item(__('manager.roles'), $name, $id);
        }

        foreach (array_keys($session->unknownRoles) as $role) {
            $session->warning('plugins.importexport.users.import.warning.unknownRole', ['role' => $role]);
        }

        if ($session->withLink > 0) {
            $session->warning('plugins.importexport.users.import.warning.passwordLink', ['count' => $session->withLink]);
        }

        if ($session->withoutPassword > 0) {
            $session->warning('plugins.importexport.users.import.warning.noPassword', ['count' => $session->withoutPassword]);
        }
    }
}
