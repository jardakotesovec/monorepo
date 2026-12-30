<?php

namespace Pkp\Core\Decisions;

use Illuminate\Support\Str;
use Pkp\Core\Enums\DecisionType;
use UnexpectedValueException;

/**
 * What the editors of this application can decide.
 *
 * It is a list of rules, each with its kind of decision. ApplicationDefinition::decisions() makes it
 * out of the rules of the core and its own:
 *
 *     return new Decisions([
 *         new SendToInternalReview(PressDecision::SendToInternalReview),
 *         new Rules\Accept(PressDecision::AcceptInternal, WorkflowStage::InternalReview),
 *         new Rules\Accept(DecisionType::Accept),
 *     ]);
 */
final readonly class Decisions
{
    /** @param list<DecisionRules> $rules in the order in which they are offered */
    public function __construct(public array $rules) {}

    /** For a workflow with one review. */
    public static function withOneReview(): self
    {
        return new self([
            new Rules\SendToReview(DecisionType::SendToReview),
            new Rules\SkipReview(DecisionType::SkipReview),
            new Rules\RevertInitialDecline(DecisionType::RevertInitialDecline),
            new Rules\RequestRevisions(DecisionType::RequestRevisions),
            new Rules\RequestResubmission(DecisionType::RequestResubmission),
            new Rules\Accept(DecisionType::Accept),
            new Rules\NewReviewRound(DecisionType::NewReviewRound),
            new Rules\CancelReviewRound(DecisionType::CancelReviewRound),
            new Rules\RevertDecline(DecisionType::RevertDecline),
            new Rules\SendToProduction(DecisionType::SendToProduction),
            new Rules\BackFromCopyediting(DecisionType::BackFromCopyediting),
            new Rules\BackFromProduction(DecisionType::BackFromProduction),
            new Rules\ReturnToWorkflow(DecisionType::ReturnToWorkflow),
            new Rules\ReturnToDone(DecisionType::ReturnToDone),
            new Rules\MoveToDone(DecisionType::MoveToDone),
            new Rules\InitialDecline(DecisionType::InitialDecline),
            new Rules\Decline(DecisionType::Decline),
            ...array_map(fn (DecisionType $type) => new Rules\Recommendation($type), [
                DecisionType::RecommendRevisions, DecisionType::RecommendResubmission, DecisionType::RecommendAccept, DecisionType::RecommendDecline,
            ]),
        ]);
    }

    /** When it can be taken, what it changes and what belongs to it. */
    public function rulesOf(DecisionKind $kind): DecisionRules
    {
        return array_find($this->rules, fn (DecisionRules $rules) => $rules->kind === $kind)
            ?? throw new UnexpectedValueException("Nobody can decide [$kind->name] here.");
    }

    /** By its number in the database. */
    public function kind(int $value): DecisionKind
    {
        return $this->find(fn (DecisionKind $kind) => $kind->value === $value)
            ?? throw new UnexpectedValueException("There is no decision with the number [$value].");
    }

    /** By its name in the API, null if there is none. */
    public function named(mixed $name): ?DecisionKind
    {
        return $this->find(fn (DecisionKind $kind) => Str::camel($kind->name) === $name);
    }

    /** @return list<DecisionKind> */
    public function kinds(): array
    {
        return array_column($this->rules, 'kind');
    }

    /** @return list<DecisionKind> all that are like one of these, for a query */
    public function like(DecisionType ...$types): array
    {
        return array_values(array_filter($this->kinds(), fn (DecisionKind $kind) => in_array($kind->like(), $types, true)));
    }

    /** @return list<DecisionKind> advice to the deciding editor, in the order in which it is offered */
    public function recommendations(): array
    {
        return array_column(array_filter($this->rules, fn (DecisionRules $rules) => $rules->isRecommendation()), 'kind');
    }

    /** @param callable(DecisionKind): bool $matches */
    private function find(callable $matches): ?DecisionKind
    {
        return array_find($this->kinds(), $matches);
    }
}
