<?php

namespace Clumsy;

use Pkp\Core\Events\HeadComposing;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Plugins\Plugin;
use RuntimeException;

/** Fails wherever it shows something on a page. */
final class ClumsyPlugin extends Plugin
{
    public function boot(): void
    {
        $this->listen(HeadComposing::class, fn () => throw new RuntimeException('in the head'));
        $this->listen(HeadComposing::class, fn (HeadComposing $event) => $event->head->meta('mood', 'Well done'));
        $this->fill('home.before', 'clumsy::broken', fn () => throw new RuntimeException('in the data of a slot'));
        $this->fill('site.footer', 'clumsy::broken', fn () => ['place' => 'slot']);
        $this->extend(SidebarBlock::class, BlockWithoutData::class, BlockWithoutView::class, BlockWithBrokenView::class, BlockNobodyCanMake::class);
        $this->extend(ImportExportTool::class, ToolNobodyCanMake::class, ToolWithoutTitle::class, ToolWithoutOperations::class);
    }
}
