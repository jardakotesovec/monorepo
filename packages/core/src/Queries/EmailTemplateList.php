<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\Installation\EmailTexts;
use Pkp\Core\Mail\Mailables;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\DefaultEmailTemplate;
use Pkp\Core\Models\EmailTemplate;
use Pkp\Core\Models\User;

/**
 * The templates of a context: one for each email, which is an unsaved model as
 * long as the context has not changed the installed text, and the additional ones.
 */
final readonly class EmailTemplateList
{
    public function __construct(private Mailables $mailables, private EmailTexts $texts) {}

    /** @return Collection<string, EmailTemplate> by key, in the order of the emails and with the additional ones after their email */
    public function all(Context $context): Collection
    {
        $mails = $this->mailables->in($context);
        $saved = $context->emailTemplates()->with('userGroups')->orderBy('email_id')->get()->keyBy('email_key');
        $defaults = DefaultEmailTemplate::query()->whereIn('email_key', $mails->keys())->get()->groupBy('email_key');
        $additional = $saved->filter->isAdditional()->groupBy('alternate_to');

        $templates = $mails->flatMap(function (string $mail, string $key) use ($context, $saved, $defaults, $additional) {
            $own = $saved->get($key) ?? new EmailTemplate(['email_key' => $key, 'context_id' => $context->id, 'alternate_to' => null, 'restrict_to_user_groups' => false])
                ->setRelation('userGroups', new Collection);

            $own->setRelation('defaults', $this->texts->withTextToSend($mail, $defaults->get($key, new Collection)));

            return [$own, ...$additional->get($key, new Collection)->each->setRelation('defaults', new Collection)];
        });

        return new Collection($templates->each->setRelation('context', $context)->keyBy('email_key'));
    }

    /**
     * Those that the user can choose from when writing. Who manages the templates sees all.
     *
     * @return Collection<string, EmailTemplate>
     */
    public function usableBy(User $user, Context $context): Collection
    {
        $templates = $this->all($context);

        if ($user->can('create', [EmailTemplate::class, $context])) {
            return $templates;
        }

        $groupIds = $user->accessIn($context)->userGroupIds;

        return $templates->filter(fn (EmailTemplate $template) => ! $template->restrict_to_user_groups
            || $template->userGroups->pluck('user_group_id')->intersect($groupIds)->isNotEmpty());
    }
}
