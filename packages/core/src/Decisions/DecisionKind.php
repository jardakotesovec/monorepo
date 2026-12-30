<?php

namespace Pkp\Core\Decisions;

use BackedEnum;
use Pkp\Core\Enums\DecisionType;

/**
 * What an editor decided or recommended, stored in edit_decisions.decision.
 *
 * An enum cannot be extended, so an application with decisions of its own has a second enum for them. Which ones
 * can be taken is said by Decisions.
 */
interface DecisionKind extends BackedEnum
{
    /**
     * The decision that this one is like for everybody who only wants to know how it ended, e.g. to accept something in
     * the internal review is like Accept. Null if the core knows none. Compare this and not the decision itself. What a
     * decision does is said by its DecisionRules.
     */
    public function like(): ?DecisionType;
}
