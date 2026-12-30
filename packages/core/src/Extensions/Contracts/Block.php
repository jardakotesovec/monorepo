<?php

namespace Pkp\Core\Extensions\Contracts;

/**
 * A part of a public page that the managers choose and put in order. Offer
 * one of the kinds: HomepageBlock, SidebarBlock or one of the application.
 *
 * Its data() is only called where the block is chosen. It loads all that the
 * view shows, which must not query.
 */
interface Block
{
    /** Stored where the block is chosen. Never change it. */
    public function key(): string;

    /** For the managers. */
    public function title(): string;

    /** Name of the view that shows it. A theme can have its own. */
    public function view(): string;
}
