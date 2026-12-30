<?php

namespace Tests\Feature\Accounts;

use App\Models\Subscription;
use App\Models\SubscriptionType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Actions\Accounts\MergeUsers;
use Pkp\Core\Actions\Comments\ModerateComment;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\UsersMerged;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Support\AssocType;
use RuntimeException;
use Tests\ReadsAuditLog;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class MergeUsersTest extends TestCase
{
    use AccountHelpers, ReadsAuditLog, RefreshDatabase;

    private Journal $journal;

    private User $old;

    private User $new;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create(['path' => 'physics']);
        $this->old = $this->userWithRole(Role::Author, $this->journal);
        $this->new = $this->userWithRole(Role::Reader, $this->journal);
    }

    public function test_it_knows_every_column_that_names_a_user(): void
    {
        $special = ['user_user_groups.user_id', 'subscriptions.user_id'];
        $handled = [...$special, ...MergeUsers::DELETED];
        foreach (MergeUsers::MOVED as $table => $columns) {
            $handled = [...$handled, ...array_map(fn (string $column) => "$table.$column", $columns)];
        }
        foreach (array_keys(MergeUsers::MOVED_ONCE) as $table) {
            $handled[] = "$table.user_id";
        }

        $references = collect(Schema::getTables(Schema::getCurrentSchemaName()))->pluck('name')
            ->flatMap(fn (string $table) => collect(Schema::getForeignKeys($table))
                ->where('foreign_table', 'users')->map(fn (array $key) => "$table.{$key['columns'][0]}"));

        $this->assertNotEmpty($references);
        $this->assertSame([], $references->diff($handled)->values()->all());

        foreach ($handled as $column) {
            $this->assertTrue(Schema::hasColumn(...explode('.', $column)), $column);
        }
    }

    public function test_work_moves_to_the_other_account(): void
    {
        $this->collectAuditLog();
        $submission = Submission::factory()->create(['context_id' => $this->journal->id]);
        $both = Submission::factory()->create(['context_id' => $this->journal->id]);
        $assignment = $this->assign($this->old, $submission, Role::Author);
        $twice = $this->assign($this->old, $both, Role::Author);
        $theirs = $twice->replicate()->fill(['user_id' => $this->new->id]);
        $theirs->save();
        $review = ReviewAssignment::factory()->create(['reviewer_id' => $this->old->id]);
        $entry = EventLogEntry::factory()->create(['user_id' => $this->old->id]);
        $about = EventLogEntry::factory()->create(['assoc_type' => AssocType::of(User::class), 'assoc_id' => $this->old->id]);
        $this->old->update(['interests' => ['optics', 'waves']]);
        $this->new->update(['interests' => ['optics']]);
        $comment = UserComment::factory()->create(['user_id' => $this->old->id]);
        app(ModerateComment::class)->approve($comment, $this->old);
        $this->old->createToken('script');
        $new = $this->new->fresh();

        $this->merge($this->old, $this->new);

        $this->assertNull(User::find($this->old->id));
        $this->assertSame($this->new->id, $assignment->fresh()->user_id);
        $this->assertNull($twice->fresh());
        $this->assertSame($this->new->id, $theirs->fresh()->user_id);
        $this->assertSame($this->new->id, $review->fresh()->reviewer_id);
        $this->assertSame($this->new->id, $entry->fresh()->user_id);
        $this->assertSame($this->new->id, $about->fresh()->assoc_id);
        $this->assertSame([$this->new->id, $this->new->id], [$comment->fresh()->user_id, $comment->fresh()->approved_by_user_id]);
        $this->assertEqualsCanonicalizing(['optics', 'waves'], $this->new->fresh()->interests);
        $this->assertSame(0, DB::table('personal_access_tokens')->count());
        $this->assertAudited(AuditEvent::UsersMerged, ['targetUserId' => $this->new->id, 'mergedUserId' => $this->old->id]);

        // Who the person is stays as it was.
        foreach (['username', 'email', 'password', 'disabled'] as $attribute) {
            $this->assertSame($new->$attribute, $this->new->fresh()->$attribute);
        }
        $this->assertSame($new->name(), $this->new->fresh()->name());
    }

    public function test_roles_move_with_their_history_but_not_twice(): void
    {
        $shared = UserGroup::factory()->create(['context_id' => $this->journal->id, 'role_id' => Role::Reviewer]);
        $formerly = UserGroup::factory()->create(['context_id' => $this->journal->id, 'role_id' => Role::Author]);
        $this->old->memberships()->createMany([
            ['user_group_id' => $shared->id, 'date_start' => now()->subYears(3), 'date_end' => now()->subYears(2)],
            ['user_group_id' => $shared->id, 'date_start' => now()->subYear()],
            ['user_group_id' => $formerly->id, 'date_start' => now()->subYear()],
        ]);
        $this->new->memberships()->createMany([
            ['user_group_id' => $shared->id, 'date_start' => now()->subMonth()],
            // Held in the past only, so the present role of the old account counts.
            ['user_group_id' => $formerly->id, 'date_start' => now()->subYears(5), 'date_end' => now()->subYears(4)],
        ]);

        $this->merge($this->old, $this->new);

        $this->assertSame(1, $this->new->memberships()->active()->where('user_group_id', $shared->id)->count());
        $this->assertSame(2, $this->new->memberships()->where('user_group_id', $shared->id)->count());
        $this->assertSame(1, $this->new->memberships()->active()->where('user_group_id', $formerly->id)->count());
        $this->assertSame(2, $this->new->memberships()->where('user_group_id', $formerly->id)->count());
    }

    public function test_the_better_subscription_is_kept(): void
    {
        $type = SubscriptionType::factory()->create(['journal_id' => $this->journal->id]);
        $of = fn (User $user) => ['journal_id' => $this->journal->id, 'type_id' => $type->id, 'user_id' => $user->id];
        $valid = Subscription::factory()->create($of($this->old));
        $ended = Subscription::factory()->ended()->create($of($this->new));

        $this->merge($this->old, $this->new);

        $this->assertSame($this->new->id, $valid->fresh()->user_id);
        $this->assertNull($ended->fresh());

        $third = $this->userWithRole(Role::Reader, $this->journal);
        $worse = Subscription::factory()->ended()->create($of($third));
        $this->merge($third, $this->new);
        $this->assertNull($worse->fresh());
        $this->assertNotNull($valid->fresh());
    }

    public function test_all_or_nothing(): void
    {
        $review = ReviewAssignment::factory()->create(['reviewer_id' => $this->old->id]);
        Event::listen(UsersMerged::class, fn () => throw new RuntimeException('Something is wrong.'));

        try {
            $this->merge($this->old, $this->new);
            $this->fail();
        } catch (RuntimeException) {
        }

        $this->assertNotNull(User::find($this->old->id));
        $this->assertSame($this->old->id, $review->fresh()->reviewer_id);
    }

    public function test_the_api(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->journal);
        Sanctum::actingAs($manager);
        $url = '/api/v2/journals/physics/users/'.$this->old->id.'/merge';
        $stranger = $this->userWithRole(Role::Reader, Journal::factory()->create());

        $this->postJson($url)->assertUnprocessable();
        $this->postJson($url, ['intoUserId' => $this->old->id])->assertUnprocessable();
        $this->postJson($url, ['intoUserId' => $stranger->id])->assertUnprocessable();
        $this->getJson($url)->assertMethodNotAllowed();
        $this->assertNotNull(User::find($this->old->id));

        $this->postJson($url, ['intoUserId' => $this->new->id])->assertOk()->assertJsonPath('data.id', $this->new->id)->assertJsonCount(2, 'data.roles');
        $this->assertNull(User::find($this->old->id));
        $this->postJson($url, ['intoUserId' => $this->new->id])->assertNotFound();
    }

    public function test_nobody_gains_power_by_a_merge(): void
    {
        // Roles in a journal that the manager does not manage would come along.
        $manager = $this->userWithRole(Role::Manager, $this->journal);
        $powerful = $this->userWithRole(Role::Manager, Journal::factory()->create());
        $this->giveRole($powerful, Role::Reader, $this->journal);
        $admin = $this->userWithRole(Role::SiteAdmin, null);
        $this->giveRole($admin, Role::Reader, $this->journal);
        Sanctum::actingAs($manager);

        foreach ([$powerful, $admin] as $target) {
            $this->postJson("/api/v2/journals/physics/users/$target->id/merge", ['intoUserId' => $manager->id])->assertForbidden();
        }

        $this->assertSame(1, $manager->memberships()->count());
    }

    private function merge(User $user, User $into): void
    {
        app(MergeUsers::class)->handle($user, $into);
    }
}
