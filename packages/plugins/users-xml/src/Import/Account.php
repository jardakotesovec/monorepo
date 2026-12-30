<?php

namespace UsersXml\Import;

use Pkp\Core\Models\User;

/** Whom a user of the file turned out to be. */
final readonly class Account
{
    /**
     * @param  bool  $needsPassword  because there was none in the file that can be used
     * @param  bool  $isInvited  whether an email with a link to choose one was sent
     */
    public function __construct(
        public User $user,
        public bool $isNew = false,
        public bool $needsPassword = false,
        public bool $isInvited = false,
    ) {}
}
