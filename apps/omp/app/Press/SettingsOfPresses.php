<?php

namespace App\Press;

use App\Onix\CodeList;
use App\Onix\CodeLists;
use Pkp\Core\Context\CommonSettings;
use Pkp\Core\Context\SettingsGroups;
use Pkp\Core\Models\Context as Press;

/** What the settings of a press have besides those that all applications share. */
final readonly class SettingsOfPresses implements SettingsGroups
{
    public function __construct(private CodeLists $codes) {}

    public function fields(): array
    {
        return array_merge_recursive(CommonSettings::fields(), [
            'masthead' => ['publisher', 'location', 'code_type', 'code_value'],
            'appearance' => [
                'browse_lists', 'catalog_sort_option', 'cover_thumbnails_max_width', 'cover_thumbnails_max_height', 'display_featured_books', 'display_new_releases',
            ],
            'submission' => ['reviewer_suggestions_help'],
            'metadata' => ['thema'],
            'review' => ['internal_review_guidelines'],
            'dois' => ['doi_chapter_suffix_pattern', 'doi_file_suffix_pattern'],
            'access' => ['restrict_work_access'],
            'payments' => ['payments_enabled', 'payment_plugin_name', 'manual_payment_instructions'],
        ]);
    }

    public function choices(string $group, Press $press): array
    {
        return match ($group) {
            'masthead' => ['codeTypes' => $this->codes->choices(CodeList::PublisherCodeTypes)],
            default => [],
        };
    }
}
