<?php

namespace Clumsy;

use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use RuntimeException;

final readonly class BlockWithoutData implements SidebarBlock
{
    public function key(): string
    {
        return 'clumsy-data';
    }

    public function title(): string
    {
        return 'Without data';
    }

    public function view(): string
    {
        return 'clumsy::broken';
    }

    public function data(Context|Site $owner, ?User $reader): array
    {
        throw new RuntimeException('in the data of a block');
    }
}
