<?php

namespace UsersXml\Import;

use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;

/** The import of one file, and what is to be said at its end. */
final class Session
{
    /** Which user messages are about at the moment. */
    public ?string $place = null;

    public bool $isEmpty = true;

    public readonly Context $context;

    /** Who does it. Null for a command without a user. */
    public readonly ?User $actor;

    /** @var Collection<int, UserGroup> roles of the context */
    public Collection $groups;

    /** @var list<Element> `user_group`: the roles of the context that the file is from */
    public array $describedGroups = [];

    /** @var array<int, string> names of roles that the context did not have before, by id */
    public array $newGroups = [];

    /** @var array<string, true> names of roles that nobody could be given */
    public array $unknownRoles = [];

    /** How many got an email with a link to choose a password. */
    public int $withLink = 0;

    /** How many have to ask for one themselves. */
    public int $withoutPassword = 0;

    public function __construct(public readonly Run $run)
    {
        $this->context = $run->context;
        $this->actor = $run->user;
        $this->loadGroups();
    }

    /** Again after something was taken back. */
    public function loadGroups(): void
    {
        $this->groups = $this->context->userGroups()->orderBy('user_group_id')->get();
    }

    public function taken(Account $account): void
    {
        $this->run->report->item(
            __($account->isNew ? 'manager.users' : 'plugins.importexport.users.import.existing'),
            "{$account->user->name()} ({$account->user->username})",
            $account->user->id,
        );

        if ($account->isNew && $account->needsPassword) {
            $account->isInvited ? $this->withLink++ : $this->withoutPassword++;
        }
    }

    /** @param array<string, mixed> $values */
    public function warning(string $key, array $values = []): void
    {
        $this->run->report->warning(__($key, $values), $this->place);
    }
}
