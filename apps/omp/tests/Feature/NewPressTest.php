<?php

namespace Tests\Feature;

use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Enums\NavigationMenuItemType;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\EditorialTaskTemplate;
use Tests\TestCase;

/** What a press has from the start, besides the roles of RolesTest. */
final class NewPressTest extends TestCase
{
    public function test_only_the_book_and_its_chapters_count_as_used(): void
    {
        $this->assertSame(['MANUSCRIPT', 'CHAPTER', 'IMAGE', 'STYLE'], $this->press->genres()->where('supplementary', false)->orderBy('genre_id')->pluck('entry_key')->all());
    }

    public function test_it_can_ask_for_an_index_and_link_to_the_search(): void
    {
        $this->assertTrue($this->press->navigationMenuItems()->where('type', NavigationMenuItemType::Search)->exists());
        $titles = $this->press->taskTemplates()->get()->map(fn (EditorialTaskTemplate $template) => (string) $template->title)->all();
        $this->assertSame([], array_diff(['Index Requested', 'Index Completed'], $titles));
    }

    public function test_it_begins_with_the_settings_and_roles_of_version_3(): void
    {
        $this->assertSame(MetadataRequirement::Enabled, $this->press->type);
        $this->assertSame(['Author', 'Translator', 'Chapter Author', 'Volume editor'], $this->press->contributorRoles()->orderBy('contributor_role_id')->get()->map(fn (ContributorRole $role) => (string) $role->name)->all());
    }
}
