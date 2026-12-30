<?php

namespace Pkp\Core\Invitations;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\UserGroup;

/** A role that somebody is invited to, as kept in the payload of the invitation. */
final readonly class OfferedRole
{
    public function __construct(
        public UserGroup $userGroup,
        public ?CarbonImmutable $from,
        public ?CarbonImmutable $until,
        public ?bool $masthead,
    ) {}

    /** @return Collection<int, self> */
    public static function of(Invitation $invitation): Collection
    {
        return self::ofAll([$invitation])[$invitation->id];
    }

    /**
     * For a list of invitations, with one query for the user groups.
     *
     * @param  iterable<Invitation>  $invitations
     * @return array<int, Collection<int, self>> by id of the invitation
     */
    public static function ofAll(iterable $invitations): array
    {
        $invitations = collect($invitations)->keyBy('invitation_id');
        $offers = $invitations->map(fn (Invitation $invitation) => collect($invitation->payload['userGroupsToAdd'] ?? []));
        $groups = UserGroup::query()->findMany($offers->flatten(1)->pluck('userGroupId')->unique());

        return $offers->map(fn (Collection $offers, int $id) => $offers
            // Never a group of another context, whatever the payload says.
            ->filter(fn (array $offer) => $groups->find($offer['userGroupId'])?->context_id === $invitations[$id]->context_id)
            ->map(fn (array $offer) => new self(
                $groups->find($offer['userGroupId']),
                self::date($offer['dateStart'] ?? null),
                self::date($offer['dateEnd'] ?? null),
                isset($offer['masthead']) ? (bool) $offer['masthead'] : null,
            ))
            ->values())->all();
    }

    private static function date(?string $date): ?CarbonImmutable
    {
        return blank($date) ? null : CarbonImmutable::parse($date);
    }
}
