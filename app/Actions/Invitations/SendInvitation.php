<?php

namespace App\Actions\Invitations;

use App\Auth\Audit;
use App\Auth\AuditEvent;
use App\Enums\InvitationStatus;
use App\Enums\InvitationType;
use App\Events\InvitationSent;
use App\Invitations\InvitationLink;
use App\Models\Invitation;
use App\Models\Journal;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Asks somebody by email to confirm something. A new invitation takes the place
 * of an open one of the same kind.
 */
final readonly class SendInvitation
{
    public function __construct(private Audit $audit) {}

    /**
     * @param  User|string  $to  an account, or the address of somebody who has none
     * @param  array<string, mixed>  $payload  depends on the type
     * @param  array{subject: string, body: string}|null  $message
     */
    public function handle(
        InvitationType $type,
        ?Journal $journal,
        User|string $to,
        ?User $inviter = null,
        array $payload = [],
        ?CarbonInterface $expires = null,
        ?array $message = null,
    ): InvitationLink {
        return DB::transaction(function () use ($type, $journal, $to, $inviter, $payload, $expires, $message) {
            $this->withdrawPrevious($type, $journal, $to, $payload);

            $key = Str::random(48);
            $invitation = Invitation::create([
                'type' => $type,
                'status' => InvitationStatus::Pending,
                'context_id' => $journal?->id,
                'user_id' => $to instanceof User ? $to->id : null,
                'email' => $to instanceof User ? null : $to,
                'inviter_id' => $inviter?->id,
                'payload' => $payload,
                'key_hash' => Hash::make($key),
                'expiry_date' => $expires ?? now()->addDays(config('ojs.invitation_days')),
            ]);

            $link = new InvitationLink($invitation, $key);

            // The link for reviewers is part of the mails about the review.
            if ($type !== InvitationType::ReviewerAccess) {
                InvitationSent::dispatch($invitation, $link, $message);
            }

            $this->audit->record(AuditEvent::InvitationSent, ['invitationId' => $invitation->id, 'type' => $type->value]);

            return $link;
        });
    }

    /** @param array<string, mixed> $payload */
    private function withdrawPrevious(InvitationType $type, ?Journal $journal, User|string $to, array $payload): void
    {
        Invitation::query()
            ->where('type', $type)
            ->where('status', InvitationStatus::Pending)
            // An account has one address, whatever journal the change was asked for in.
            ->when($type !== InvitationType::EmailChange, fn (Builder $query) => $query->where('context_id', $journal?->id))
            ->when($type === InvitationType::ReviewerAccess, fn (Builder $query) => $query->where('payload->reviewAssignmentId', $payload['reviewAssignmentId']))
            ->where(fn (Builder $query) => $to instanceof User
                ? $query->where('user_id', $to->id)->orWhereRaw('LOWER(email) = ?', [Str::lower($to->email)])
                : $query->whereRaw('LOWER(email) = ?', [Str::lower($to)]))
            ->update(['status' => InvitationStatus::Cancelled]);
    }
}
