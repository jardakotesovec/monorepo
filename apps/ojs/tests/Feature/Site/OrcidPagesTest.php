<?php

namespace Tests\Feature\Site;

use Pkp\Core\Models\Site;

final class OrcidPagesTest extends PageTestCase
{
    public function test_why_authors_are_asked_for_their_orcid_id(): void
    {
        $this->journal->update(['orcid_enabled' => true, 'orcid_api_type' => 'publicProduction', 'enabled' => false]);
        $this->visit('/physics/orcid/about')->assertOk()->assertSee(__('orcid.about.title'))
            ->assertSee('https://info.orcid.org/whats-so-special-about-signing-in/')->assertSee('<svg class="orcid_icon"', false)
            ->assertDontSee('six-ways')->assertDontSee('wp-content');

        // Links in old emails work when ORCID is off, and the page says what was set last.
        $this->journal->update(['orcid_enabled' => false, 'orcid_api_type' => 'memberProduction']);
        $this->visit('/physics/orcid/about')->assertOk()->assertSee('six-ways');
        $this->visit('/index/orcid/about')->assertOk()->assertDontSee('six-ways');

        // What the site has set counts for all journals.
        Site::current()->update(['orcid_enabled' => true, 'orcid_api_type' => 'memberSandbox']);
        $this->visit('/physics/orcid/about')->assertOk()->assertSee('six-ways');
    }

    public function test_messages_may_have_links_in_some_languages(): void
    {
        $this->journal->update(['supported_locales' => ['en', 'ar', 'de']]);

        $this->visit('/physics/ar/orcid/about')->assertOk()->assertSee('<a href="https://orcid.org">orcid.org</a>', false);
        $this->visit('/physics/de/login/lostPassword')->assertOk()->assertDontSee('&lt;br', false);
    }
}
