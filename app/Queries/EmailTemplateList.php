<?php

namespace App\Queries;

use App\Installation\EmailTexts;
use App\Mail\Mailables;
use App\Models\DefaultEmailTemplate;
use App\Models\EmailTemplate;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * The templates of a journal: one for each email, which is an unsaved model as
 * long as the journal has not changed the installed text, and the additional ones.
 */
final readonly class EmailTemplateList
{
    public function __construct(private Mailables $mailables, private EmailTexts $texts) {}

    /** @return Collection<string, EmailTemplate> by key, in the order of the emails and with the additional ones after their email */
    public function all(Journal $journal): Collection
    {
        $mails = $this->mailables->in($journal);
        $saved = $journal->emailTemplates()->with('userGroups')->orderBy('email_id')->get()->keyBy('email_key');
        $defaults = DefaultEmailTemplate::query()->whereIn('email_key', $mails->keys())->get()->groupBy('email_key');
        $additional = $saved->filter->isAdditional()->groupBy('alternate_to');

        $templates = $mails->flatMap(function (string $mail, string $key) use ($journal, $saved, $defaults, $additional) {
            $own = $saved->get($key) ?? new EmailTemplate(['email_key' => $key, 'context_id' => $journal->id, 'alternate_to' => null, 'restrict_to_user_groups' => false])
                ->setRelation('userGroups', new Collection);

            $own->setRelation('defaults', $defaults->get($key) ?? $this->texts->of($mail));

            return [$own, ...$additional->get($key, new Collection)->each->setRelation('defaults', new Collection)];
        });

        return new Collection($templates->each->setRelation('journal', $journal)->keyBy('email_key'));
    }

    /**
     * Those that the user can choose from when writing. Who manages the templates sees all.
     *
     * @return Collection<string, EmailTemplate>
     */
    public function usableBy(User $user, Journal $journal): Collection
    {
        $templates = $this->all($journal);

        if ($user->can('create', [EmailTemplate::class, $journal])) {
            return $templates;
        }

        $groupIds = $user->accessIn($journal)->userGroupIds;

        return $templates->filter(fn (EmailTemplate $template) => ! $template->restrict_to_user_groups
            || $template->userGroups->pluck('user_group_id')->intersect($groupIds)->isNotEmpty());
    }
}
