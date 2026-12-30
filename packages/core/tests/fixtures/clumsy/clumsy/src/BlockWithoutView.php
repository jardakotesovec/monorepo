<?php

namespace Clumsy;

use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use RuntimeException;

final readonly class BlockWithoutView implements SidebarBlock
{
    public function key(): string
    {
        return 'clumsy-no-view';
    }

    public function title(): string
    {
        return 'Without a view';
    }

    public function view(): string
    {
        throw new RuntimeException('in the name of a view');
    }

    public function data(Context|Site $owner, ?User $reader): array
    {
        return [];
    }
}
