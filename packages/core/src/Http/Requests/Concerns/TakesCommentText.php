<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Pkp\Core\Rules\HasText;

/** What a reader writes below an article. */
trait TakesCommentText
{
    /** @return list<mixed> */
    protected function commentRules(): array
    {
        return ['required', 'string', 'max:10000', new HasText];
    }
}
