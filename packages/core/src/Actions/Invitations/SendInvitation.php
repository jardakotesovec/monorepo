<?php

namespace Pkp\Core\Actions\Invitations;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Events\InvitationSent;
use Pkp\Core\Invitations\InvitationLink;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\User;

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
        ?Context $context,
        User|string $to,
        ?User $inviter = null,
        array $payload = [],
        ?CarbonInterface $expires = null,
        ?array $message = null,
    ): InvitationLink {
        return DB::transaction(function () use ($type, $context, $to, $inviter, $payload, $expires, $message) {
            $this->withdrawPrevious($type, $context, $to, $payload);

            $key = Str::random(48);
            $invitation = Invitation::create([
                'type' => $type,
                'status' => InvitationStatus::Pending,
                'context_id' => $context?->id,
                'user_id' => $to instanceof User ? $to->id : null,
                'email' => $to instanceof User ? null : $to,
                'inviter_id' => $inviter?->id,
                'payload' => $payload,
                'key_hash' => Hash::make($key),
                'expiry_date' => $expires ?? now()->addDays(config('pkp.invitation_days')),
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
    private function withdrawPrevious(InvitationType $type, ?Context $context, User|string $to, array $payload): void
    {
        Invitation::query()
            ->where('type', $type)
            ->where('status', InvitationStatus::Pending)
            // An account has one address, whatever context the change was asked for in.
            ->when($type !== InvitationType::EmailChange, fn (Builder $query) => $query->where('context_id', $context?->id))
            ->when($type === InvitationType::ReviewerAccess, fn (Builder $query) => $query->where('payload->reviewAssignmentId', $payload['reviewAssignmentId']))
            ->where(fn (Builder $query) => $to instanceof User
                ? $query->where('user_id', $to->id)->orWhereRaw('LOWER(email) = ?', [Str::lower($to->email)])
                : $query->whereRaw('LOWER(email) = ?', [Str::lower($to)]))
            ->update(['status' => InvitationStatus::Cancelled]);
    }
}
