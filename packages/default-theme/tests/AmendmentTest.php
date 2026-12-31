<?php

namespace DefaultTheme\Tests;

use Pkp\Core\Enums\UpdateType;
use Pkp\Core\Testing\HasPublishedWork;
use Pkp\Core\Testing\TestCase;

/** What readers learn about a version that corrects the one before. */
final class AmendmentTest extends TestCase
{
    use HasPublishedWork;

    public function test_readers_are_told_why_there_is_a_new_version(): void
    {
        $this->context->update(['theme_plugin_path' => 'default']);
        $this->publish();
        $notice = __('submission.files.amendmentNotice');
        $this->pageOfWork()->assertOk()->assertDontSee($notice);

        $this->publication()->update(['summary_of_changes' => ['en' => '<p>Better pictures</p>']]);
        $this->pageOfWork()->assertSee("$notice</h2>", false)->assertSee('<p>Better pictures</p>', false);

        // "New version" says nothing. A retraction is said also without a text.
        $this->publication()->update(['update_type' => UpdateType::NewVersion, 'summary_of_changes' => null]);
        $this->pageOfWork()->assertDontSee($notice);
        $this->publication()->update(['update_type' => UpdateType::Retraction]);
        $this->pageOfWork()->assertSee("$notice: Retraction</h2>", false);
    }
}
