<?php

namespace UsersXml\Import;

use App\ImportExport\Run;
use App\ImportExport\Xml\Element;
use App\Models\Journal;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Database\Eloquent\Collection;

/** The import of one file, and what is to be said at its end. */
final class Session
{
    /** Which user messages are about at the moment. */
    public ?string $place = null;

    public bool $isEmpty = true;

    public readonly Journal $journal;

    /** Who does it. Null for a command without a user. */
    public readonly ?User $actor;

    /** @var Collection<int, UserGroup> roles of the journal */
    public Collection $groups;

    /** @var list<Element> `user_group`: the roles of the journal that the file is from */
    public array $describedGroups = [];

    /** @var array<int, string> names of roles that the journal did not have before, by id */
    public array $newGroups = [];

    /** @var array<string, true> names of roles that nobody could be given */
    public array $unknownRoles = [];

    /** How many got an email with a link to choose a password. */
    public int $withLink = 0;

    /** How many have to ask for one themselves. */
    public int $withoutPassword = 0;

    public function __construct(public readonly Run $run)
    {
        $this->journal = $run->journal;
        $this->actor = $run->user;
        $this->loadGroups();
    }

    /** Again after something was taken back. */
    public function loadGroups(): void
    {
        $this->groups = $this->journal->userGroups()->orderBy('user_group_id')->get();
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
