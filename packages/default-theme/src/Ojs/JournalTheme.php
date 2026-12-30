<?php

namespace DefaultTheme\Ojs;

use DefaultTheme\DefaultTheme;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context as Journal;

final class JournalTheme extends DefaultTheme
{
    protected function ownViews(): string
    {
        return 'views-ojs';
    }

    protected function descriptionOption(): Field
    {
        return Field::boolean('show_description_in_journal_index')->label(self::LABEL.'showDescriptionInJournalIndex.option');
    }

    protected function ownOptions(Journal $journal): array
    {
        return [
            // Shown by context-home.blade.php.
            Field::list('journal_content_organization')->label('manager.setup.journalContentOrganization')
                ->description('manager.setup.journalContentOrganization.description')
                ->options([
                    '1' => 'manager.setup.journalContentOrganization.option.issueToc',
                    '2' => 'manager.setup.journalContentOrganization.option.recentPublished',
                    '3' => 'manager.setup.journalContentOrganization.option.categoryListing',
                ])
                // Until there is an issue, the articles stand for themselves.
                ->default($journal->getAttribute('current_issue_id') === null ? ['2'] : ['1']),
        ];
    }
}
