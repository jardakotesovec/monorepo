<?php

namespace Clumsy;

use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use RuntimeException;

final readonly class BlockNobodyCanMake implements SidebarBlock
{
    public function __construct()
    {
        throw new RuntimeException('while a block is made');
    }

    public function key(): string
    {
        return 'clumsy-made';
    }

    public function title(): string
    {
        return 'Never there';
    }

    public function view(): string
    {
        return 'clumsy::broken';
    }

    public function data(Context|Site $owner, ?User $reader): array
    {
        return [];
    }
}
