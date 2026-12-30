<?php

namespace Pkp\Core\Mail;

use Dom\HTMLDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;
use Pkp\Core\Events\MailComposing;
use Pkp\Core\Installation\EmailTexts;
use Pkp\Core\Mail\Concerns\FormatsValues;
use Pkp\Core\Mail\Variables\ContextVariables;
use Pkp\Core\Mail\Variables\RecipientVariables;
use Pkp\Core\Mail\Variables\SenderVariables;
use Pkp\Core\Mail\Variables\SubmissionVariables;
use Pkp\Core\Mail\Variables\Variables;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\EmailTemplate;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Support\Html;
use Throwable;

/**
 * An email whose text the context can change.
 *
 *     Mail::to($author)->send(new SubmissionAcknowledgement($submission));
 *     Mail::to($reviewer)->send(new ReviewReminder($review)->sentBy($editor)->written($subject, $body));
 *
 * A subclass has the attribute MailType and hands over what the email is about.
 * Its own values are methods with the attribute Variable.
 *
 * It is written when it is dispatched, not when it leaves: what happens in
 * between, even deleting what it is about, does not change it. The queue gets
 * only the finished text, encrypted because it may contain links that sign in.
 */
abstract class TemplateMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use FormatsValues, Queueable;

    /** @var list<class-string<Variables>> what the texts can use, besides sender and recipient */
    protected const array SOURCES = [ContextVariables::class];

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 600];

    /** For the header Sender, see ApplySenderRules. */
    public protected(set) ?string $envelopeSender = null;

    /** The submission it is about. Such an email is logged. */
    public protected(set) ?int $submissionId = null;

    public protected(set) ?int $senderId = null;

    /** @var list<int> */
    public protected(set) array $recipientIds = [];

    /** Without the values that are secret. */
    public protected(set) string $loggedBody = '';

    protected string $body = '';

    private bool $isComposed = false;

    private ?User $writer = null;

    /** @var array{string, string, string|null}|null subject, body, language */
    private ?array $text = null;

    /** In place of that of the template, see under() */
    private ?string $ownSubject = null;

    /** @var list<User|Contributor|string> */
    private array $recipients = [];

    /** @var list<Variables> */
    private array $sources = [];

    /** @param Context|null $about null if it comes from the site */
    public function __construct(private ?Context $about, Variables ...$sources)
    {
        $this->sources = array_values($sources);
    }

    /** Some emails are switched off in the settings of the context. Ask before sending. */
    public static function isEnabledIn(Context $context): bool
    {
        return true;
    }

    /** The email that an event of Laravel's mailer is about, if it is one of these. */
    final public static function behind(MessageSending|MessageSent $event): ?self
    {
        return $event->data['mail'][0] ?? null;
    }

    /** @return array<string, Variable> by name */
    final public static function variables(): array
    {
        return array_merge(...array_map(
            Variable::in(...),
            [...static::SOURCES, RecipientVariables::class, SenderVariables::class, static::class],
        ));
    }

    /** The user who sends it, if it is not the system. */
    public function sentBy(?User $user): static
    {
        $this->writer = $user;

        return $this;
    }

    /** What somebody wrote or chose in place of the template. The subject is plain text. Both can contain placeholders. */
    public function written(string $subject, string $body, ?string $locale = null): static
    {
        $this->text = [e($subject), $body, $locale];

        return $this;
    }

    /** The text of the template under another subject. */
    public function under(string $subject): static
    {
        $this->ownSubject = e($subject);

        return $this;
    }

    /** Answers go to the context, not to whoever happened to send it. */
    public function answeredByContext(): static
    {
        return filled($this->about?->contact_email)
            ? $this->replyTo($this->about->contact_email, $this->about->contact_name)
            : $this;
    }

    /** Adds a file from the private disk. The storage itself does not know the type of every file. */
    public function attachStored(string $path, string $name, ?string $type): static
    {
        return $this->attachFromStorageDisk('local', $path, $name, ['mime' => $type ?: 'application/octet-stream']);
    }

    /**
     * What the placeholders stand for, for somebody who is writing the text.
     * Secrets are missing, so their placeholders stay in the text.
     *
     * @return array<string, string> HTML by name
     */
    final public function preview(string $locale): array
    {
        return app(CurrentContext::class)->run($this->about, fn () => $this->withLocale($locale, fn () => $this->placeholders()->without($this->secrets())->all()));
    }

    /** Called before the email is sent or rendered. */
    final public function build(): void
    {
        $this->compose();
    }

    public function to($address, $name = null): static
    {
        foreach ($this->addressesToArray($address, $name) as $recipient) {
            $this->recipients[] = $recipient instanceof User || $recipient instanceof Contributor
                ? $recipient
                : $this->describe($recipient);
        }

        return parent::to($address, $name);
    }

    public function failed(Throwable $exception): void
    {
        EmailLog::record($this, failed: true);
    }

    /** What the email is about is not needed any more: the text is complete. */
    final public function __serialize(): array
    {
        $this->compose();
        $values = array_filter(get_object_vars($this), fn (mixed $value) => ! $value instanceof Model);

        // It leaves in the way that is configured then, unless another one was chosen for it.
        return $this->mailer === config('mail.default') ? [...$values, 'mailer' => null] : $values;
    }

    /** @param array<string, mixed> $values */
    final public function __unserialize(array $values): void
    {
        foreach ($values as $name => $value) {
            $this->$name = $value;
        }
    }

    protected function context(): ?Context
    {
        return $this->about;
    }

    /** Whose name stands at the address of the context, if no user sends it. */
    protected function senderName(): string
    {
        return (string) $this->about?->contact_name;
    }

    protected function recipientNames(): string
    {
        return new RecipientVariables($this->recipients)->recipientName();
    }

    /** Added below the text, e.g. how to unsubscribe. Not part of what is logged. */
    protected function footer(): ?string
    {
        return null;
    }

    protected function newQueuedJob()
    {
        $this->compose();

        return parent::newQueuedJob();
    }

    /** Laravel's own asks the storage for the type in any case, which fails for a file that it does not recognize. */
    protected function buildDiskAttachments($message): void
    {
        foreach ($this->diskAttachments as $file) {
            $message->attachData(Storage::disk($file['disk'])->get($file['path']), $file['name'], $file['options']);
        }
    }

    /** For behind(). In an array, because a view renders everything it can that is given to it directly. */
    protected function additionalMessageData(): array
    {
        return [...parent::additionalMessageData(), 'mail' => [$this]];
    }

    /** People are addressed by the name they go by, which is not a property of the models. */
    protected function normalizeRecipient($recipient)
    {
        return parent::normalizeRecipient($recipient instanceof User || $recipient instanceof Contributor
            ? ['email' => $recipient->email, 'name' => $recipient->name()]
            : $recipient);
    }

    private function compose(): void
    {
        if ($this->isComposed) {
            return;
        }

        app(CurrentContext::class)->run($this->about, function () {
            [$subject, $body, $locale] = $this->text ?? $this->template();
            $locale ??= $this->languages()[0] ?? $this->ownLocales()[0];

            $this->locale($locale)->withLocale($locale, fn () => $this->write($this->ownSubject ?? $subject, $body));
        });

        $this->isComposed = true;
        $this->about = $this->writer = $this->text = null;
        $this->sources = $this->recipients = [];
    }

    private function write(string $subject, string $body): void
    {
        MailComposing::dispatch($this, $values = $this->placeholders());

        // The subject is logged and shown.
        $this->subject(Str::squish(Html::text($values->without($this->secrets())->fill($subject))));
        $this->body = $values->without($this->secretsInAddresses($body))->fill($body).$values->fill($this->footer() ?? '');
        $this->view('mail.layout', ['body' => $this->body]);

        $this->envelopeSender = $this->about?->envelope_sender;
        $this->senderId = $this->writer?->id;
        $this->recipientIds = array_column(array_filter($this->recipients, fn ($recipient) => $recipient instanceof User), 'user_id');

        if ($this->submissionId = $this->submission()?->id) {
            $this->loggedBody = $values->without($this->secrets())->fill($body);
        }

        if ($this->from === []) {
            $this->from(...$this->sender());
        }
    }

    private function placeholders(): Placeholders
    {
        $sources = [
            ...($this->about ? [new ContextVariables($this->about)] : []),
            ...$this->sources,
            new RecipientVariables($this->recipients),
            new SenderVariables($this->writer, $this->about),
            $this,
        ];

        $values = array_merge(...array_map(Variable::valuesOf(...), $sources));

        foreach (array_intersect(['authors', 'authorsShort'], array_keys($values)) as $name) {
            $authors = $values[$name];
            $values[$name] = fn () => $this->isForAnonymousReview() ? '' : $authors();
        }

        return new Placeholders($values);
    }

    /** @return list<string> */
    private function secrets(): array
    {
        return array_keys(array_filter(static::variables(), fn (Variable $variable) => $variable->secret));
    }

    /**
     * Those that an address or a style would take to another server, e.g. with
     * a picture, and so to whoever wrote the text.
     *
     * @return list<string>
     */
    private function secretsInAddresses(string $body): array
    {
        $places = [];

        // What is left open would be closed by something below the text.
        foreach (HTMLDocument::createFromString("$body\"'>", LIBXML_NOERROR)->querySelectorAll('*') as $element) {
            array_push($places, ...array_column(iterator_to_array($element->attributes, false), 'value'));
            $element->localName === 'style' && $places[] = $element->textContent;
        }

        // An address that begins with the secret one is on this site.
        return array_values(array_filter(
            $this->secrets(),
            fn (string $name) => array_any($places, fn (string $place) => preg_match('/\S.*\{\$'.$name.'\}/s', $place) === 1),
        ));
    }

    /** @return array{string, string, string} */
    private function template(): array
    {
        $key = MailType::of(static::class)->key ?? throw new LogicException(static::class.' has no template. Use written().');
        $template = EmailTemplate::inUse($key, $this->about)
            ?? new EmailTemplate(['email_key' => $key, 'alternate_to' => null])->setRelation('defaults', new Collection);

        if ($template->defaults->isEmpty()) {
            $template->setRelation('defaults', app(EmailTexts::class)->of(static::class));
        }

        $locale = array_find($this->languages(), fn (string $locale) => $template->bestLocale($locale) === $locale)
            ?? $template->bestLocale($this->ownLocales()[0])
            ?? throw new LogicException("The email $key has no text.");

        return [$template->text('subject')->in($locale), $template->text('body')->in($locale), $locale];
    }

    /** @return list<string> languages that a single recipient reads and the context uses */
    private function languages(): array
    {
        $recipient = count($this->recipients) === 1 ? $this->recipients[0] : null;

        return array_values(array_intersect(
            array_filter([$this->locale, ...($recipient instanceof User ? $recipient->locales ?? [] : [])]),
            $this->ownLocales(),
        ));
    }

    /** @return list<string> the main one first */
    private function ownLocales(): array
    {
        return $this->about?->locales() ?? Site::current()->locales();
    }

    /** @return array{string, string} address and name */
    private function sender(): array
    {
        $site = Site::current();

        return match (true) {
            $this->writer !== null => [$this->writer->email, $this->writer->name()],
            filled($this->about?->contact_email) => [$this->about->contact_email, $this->senderName()],
            filled($site->contact_email->best()) => [(string) $site->contact_email, (string) $site->contact_name],
            default => [config('mail.from.address'), config('mail.from.name')],
        };
    }

    private function submission(): ?Submission
    {
        return array_find($this->sources, fn (Variables $source) => $source instanceof SubmissionVariables)?->submission;
    }

    /** Reviewers of a double-anonymous review do not learn who the authors are, whatever the text says. */
    private function isForAnonymousReview(): bool
    {
        $submission = $this->submission();
        $users = array_filter($this->recipients, fn ($recipient) => $recipient instanceof User);

        return $submission !== null && $users !== [] && ReviewAssignment::query()->hidingAuthors()
            ->where('submission_id', $submission->id)
            ->whereIn('reviewer_id', array_column($users, 'user_id'))
            ->exists();
    }

    private function describe(mixed $recipient): string
    {
        $recipient = $this->normalizeRecipient($recipient);

        return ($recipient->name ?? null) ?: $recipient->email;
    }
}
