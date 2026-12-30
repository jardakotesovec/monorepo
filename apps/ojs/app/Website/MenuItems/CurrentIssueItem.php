<?php

namespace App\Website\MenuItems;

use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\User;

final class CurrentIssueItem extends JournalMenuItem
{
    public const string NAME = 'NMI_TYPE_CURRENT';

    public function name(): string
    {
        return self::NAME;
    }

    public function title(): string
    {
        return __('editor.issues.currentIssue');
    }

    public function description(): string
    {
        return __('manager.navigationMenus.current.description');
    }

    protected function path(): string
    {
        return 'issue/current';
    }

    protected function isShown(Journal $journal, ?User $reader): bool
    {
        return $journal->publishing_mode !== PublishingMode::None;
    }
}
