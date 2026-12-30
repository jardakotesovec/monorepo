<?php

namespace Pkp\Core\Mail\Variables;

use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\User;

final class RecipientVariables extends Variables
{
    /** @param list<User|Contributor|string> $recipients people, or addresses that nothing else is known of */
    public function __construct(private readonly array $recipients)
    {
        parent::__construct(null);
    }

    #[Variable('emailTemplate.variable.recipient.userFullName')]
    public function recipientName(): string
    {
        return $this->enumerate(array_map(
            fn (User|Contributor|string $recipient) => is_string($recipient) ? $recipient : $recipient->name(),
            $this->recipients,
        ));
    }

    #[Variable('emailTemplate.variable.recipient.username')]
    public function recipientUsername(): string
    {
        return $this->enumerate(array_map(
            fn (User|Contributor|string $recipient) => $recipient instanceof User ? $recipient->username : '',
            $this->recipients,
        ));
    }
}
