<?php

namespace Tests\Feature\Accounts;

use App\Actions\Accounts\DeleteUnconfirmedAccounts;
use App\Actions\Invitations\SendInvitation;
use App\Enums\InvitationType;
use App\Enums\Role;
use App\Events\InvitationSent;
use App\Events\PasswordResetRequested;
use App\Models\Invitation;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Support\Facades\Event;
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
