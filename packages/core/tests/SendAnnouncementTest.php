<?php

namespace Pkp\Core\Tests;

use Illuminate\Support\Facades\Mail;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\AnnouncementSent;
use Pkp\Core\Mail\News\AnnouncementPosted;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Context;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;

final class SendAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_everybody_with_a_role_in_the_context_gets_it(): void
    {
        Mail::fake();
        $this->createSite();
        [$context, $another] = Context::factory()->count(2)->create()->all();
        $manager = $this->userWithRole(Role::Manager, $context);
        $reader = $this->userWithRole(Role::Reader, $context);
        $this->userWithRole(Role::Reader, $another);

        AnnouncementSent::dispatch(Announcement::factory()->for($context, 'context')->create(), $manager);

        Mail::assertQueued(AnnouncementPosted::class, fn (AnnouncementPosted $mail) => $mail->hasTo($reader->email));
        Mail::assertQueuedCount(2);
    }
}
