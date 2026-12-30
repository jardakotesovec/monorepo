<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Pkp\Core\Review\Notice;
use Pkp\Core\Rules\HasText;

/**
 * For requests after which somebody gets an email: `notify: false` for none,
 * `message: {subject, body}` for a text in place of the template.
 */
trait WritesNotice
{
    public function notice(): ?Notice
    {
        return $this->boolean('notify', true)
            ? new Notice($this->user(), $this->validated('message.subject'), $this->validated('message.body'))
            : null;
    }

    /** @return array<string, list<mixed>> */
    protected function noticeRules(): array
    {
        return ['notify' => ['boolean'], ...$this->messageRules('nullable')];
    }

    /** @return array<string, list<mixed>> */
    protected function messageRules(string $presence): array
    {
        return [
            'message' => [$presence, 'array:subject,body'],
            'message.subject' => ['required_with:message', 'string', 'max:255'],
            'message.body' => ['required_with:message', 'string', new HasText],
        ];
    }
}
