<?php

namespace Pkp\Core\Dois;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Submission;

/** A submission together with its DOIs, as it goes to a registration agency. Or something that belongs to no submission. */
final readonly class DoiDeposit
{
    /**
     * @param  Model  $subject  a Submission, or an item of a kind that belongs to the context
     * @param  Collection<int, Doi>  $dois  those that are to be registered
     */
    public function __construct(public Context $context, public Model $subject, public Collection $dois) {}

    /**
     * One that is under way, as it is now. Null if there is nothing left of it:
     * something was deleted, or somebody has changed the DOIs since.
     *
     * @param  int|string  $subjectType  as in the assoc_type columns
     * @param  list<int>  $doiIds
     */
    public static function underWay(int $contextId, int|string $subjectType, int $subjectId, array $doiIds): ?self
    {
        $context = Context::find($contextId);
        /** @var class-string<Model> $class */
        $class = Relation::getMorphedModel((string) $subjectType) ?? Submission::class;
        $subject = $class::query()->find($subjectId);
        $dois = Doi::query()->whereKey($doiIds)->where('status', DoiStatus::Submitted)->get()->toBase();

        return $context === null || $subject === null || $dois->isEmpty() ? null : new self($context, $subject, $dois);
    }
}
