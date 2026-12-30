<?php

namespace Tests\Feature;

use Pkp\Core\Models\Genre;
use Tests\TestCase;

/** What a server has from the start, where it is not what the others have. */
final class NewServerTest extends TestCase
{
    public function test_it_begins_with_the_settings_of_version_3_and_nothing_for_reviewers(): void
    {
        $this->assertTrue($this->server->doi_versioning);
        $this->assertSame(0, $this->server->reviewerRecommendations()->count());
    }

    public function test_every_kind_of_file_has_a_name(): void
    {
        $this->assertSame([], $this->server->genres()->get()->filter(fn (Genre $genre) => blank($genre->name->in('en')))->pluck('entry_key')->all());
    }
}
