<?php

namespace Pkp\Core\Mail\Concerns;

use Closure;
use Illuminate\Mail\Mailables\Headers;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Notifications\UnsubscribeLink;

/**
 * Emails that users can turn off. Notifier adds the link; without it the email
 * has no footer.
 */
trait Unsubscribable
{
    protected string|Closure|null $unsubscribeUrl = null;

    /** @param string|Closure(): string $url a function if it should be in the language of the email */
    public function unsubscribeAt(string|Closure $url): static
    {
        $this->unsubscribeUrl = $url;

        return $this;
    }

    public function headers(): Headers
    {
        $url = $this->unsubscribeUrl();

        return new Headers(text: $url === null ? [] : UnsubscribeLink::headers($url));
    }

    #[Variable('emailTemplate.variable.unsubscribe', secret: true)]
    public function unsubscribeUrl(): ?string
    {
        // Is first asked for while the email is written, before it is put into the queue.
        return $this->unsubscribeUrl = value($this->unsubscribeUrl);
    }

    protected function footer(): ?string
    {
        return $this->unsubscribeUrl() === null ? null : __($this->footerKey());
    }

    protected function footerKey(): string
    {
        return 'emails.footer.unsubscribe';
    }
}
