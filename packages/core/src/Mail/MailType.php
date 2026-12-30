<?php

namespace Pkp\Core\Mail;

use Attribute;
use LogicException;
use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use ReflectionClass;

/** What the list of emails and the log say about a kind of email. */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class MailType
{
    /**
     * @param  string|null  $key  of its template, null if it is always written by hand
     * @param  string|null  $name  translation key
     * @param  string|null  $description  translation key
     * @param  list<MailGroup>  $groups
     * @param  list<Role>  $from  empty if the system sends it
     * @param  list<Role>  $to
     * @param  bool  $alternates  contexts can prepare several texts to choose from
     * @param  string|null  $subject  translation key of the default text, for the emails of plugins. Those of
     *                                the application are in database/data/email_templates.php
     * @param  string|null  $body  the same for the body
     */
    public function __construct(
        public ?string $key = null,
        public ?string $name = null,
        public ?string $description = null,
        public array $groups = [MailGroup::Other],
        public array $from = [],
        public array $to = [],
        public bool $alternates = false,
        public ?EmailLogEvent $log = null,
        public ?string $subject = null,
        public ?string $body = null,
    ) {}

    /** @param class-string<TemplateMail> $mail */
    public static function of(string $mail): self
    {
        $attributes = new ReflectionClass($mail)->getAttributes(self::class);

        return $attributes === [] ? throw new LogicException("$mail needs the attribute MailType.") : $attributes[0]->newInstance();
    }
}
