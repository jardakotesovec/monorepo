<?php

namespace Tests\Feature\Accounts;

use Illuminate\Support\Facades\Event;
use Pkp\Core\Actions\Accounts\DeleteUnconfirmedAccounts;
use Pkp\Core\Actions\Invitations\SendInvitation;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\InvitationSent;
use Pkp\Core\Events\PasswordResetRequested;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class HousekeepingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
    }

    public function test_accounts_that_were_never_confirmed_go_after_a_while(): void
    {
        Event::fake([InvitationSent::class]);
        $journal = Journal::factory()->create();
        $attributes = ['disabled' => true, 'date_validated' => null, 'date_registered' => now()];
        $waiting = $this->userWithRole(Role::Reader, $journal);
        $waiting->update($attributes);
        app(SendInvitation::class)->handle(InvitationType::Registration, $journal, $waiting, expires: now()->addDays(14));
        $disabledByManager = User::factory()->create($attributes);
        $madeByManager = User::factory()->create([...$attributes, 'disabled' => false]);

        $this->travel(20)->days();
        $this->artisan('model:prune', ['--model' => [Invitation::class]]);
        $this->assertSame(0, app(DeleteUnconfirmedAccounts::class)->handle());

        $this->travel(9)->days();
        $this->assertSame(1, app(DeleteUnconfirmedAccounts::class)->handle());
        $this->assertModelMissing($waiting);
        $this->assertModelExists($disabledByManager);
        $this->assertModelExists($madeByManager);
        $this->assertSame(0, Invitation::query()->count());
    }

    public function test_the_events_with_links_can_wait_in_a_queue(): void
    {
        Event::fake([InvitationSent::class]);
        $journal = Journal::factory()->create();
        $link = app(SendInvitation::class)->handle(InvitationType::Registration, $journal, User::factory()->create());
        $event = Event::dispatched(InvitationSent::class)->sole()[0];

        $this->assertSame($link->accept(), unserialize(serialize($event))->link->accept());

        $reset = new PasswordResetRequested(User::factory()->create(), $journal, 'token');
        $this->assertSame($reset->link(), unserialize(serialize($reset))->link());
    }
}
