<?php

namespace Clumsy;

use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

final readonly class BlockWithBrokenView implements SidebarBlock
{
    public function key(): string
    {
        return 'clumsy-view';
    }

    public function title(): string
    {
        return 'With a broken view';
    }

    public function view(): string
    {
        return 'clumsy::broken';
    }

    public function data(Context|Site $owner, ?User $reader): array
    {
        return ['place' => 'block'];
    }
}
