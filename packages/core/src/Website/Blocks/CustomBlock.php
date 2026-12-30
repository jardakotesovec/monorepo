<?php

namespace Pkp\Core\Website\Blocks;

use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Support\Localized;

/** A text that the managers wrote for the sidebar. */
final readonly class CustomBlock implements SidebarBlock
{
    public function __construct(
        /** Given once. The title can change, the key stays. */
        public string $key,
        public Localized $title,
        /** Kept as written, like the footer of the page. */
        public Localized $content,
        /** Readers see the title. Screen readers always read it. */
        public bool $showTitle,
    ) {}

    public function key(): string
    {
        return $this->key;
    }

    /** For managers, who choose from all kinds of blocks. */
    public function title(): string
    {
        return ($this->title->best() ?? $this->key).' '.__('plugins.generic.customBlock.nameSuffix');
    }

    public function view(): string
    {
        return 'components.sidebar.custom';
    }

    public function data(Context|Site $owner, ?User $reader): array
    {
        return ['block' => $this];
    }
}
