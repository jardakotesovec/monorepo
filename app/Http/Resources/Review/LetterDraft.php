<?php

namespace App\Http\Resources\Review;

use App\Mail\MailType;
use App\Mail\TemplateMail;
use App\Mail\Variable;
use App\Models\EmailTemplate;
use App\Models\Journal;
use App\Models\User;
use App\Queries\EmailTemplateList;

/** What an editor needs to write an email to reviewers or authors: the texts to start with and what their placeholders stand for. */
final readonly class LetterDraft
{
    /**
     * @param  User|list<User>  $recipients
     * @param  list<string>  $later  placeholders that depend on what the editor is about to do. They stay in the text until it is sent
     * @return array{templates: list<array<string, mixed>>, variables: array<string, array<string, string>>, placeholders: list<array{name: string, description: string}>}
     */
    public static function of(TemplateMail $mail, User|array $recipients, User $editor, Journal $journal, array $later = []): array
    {
        $key = MailType::of($mail::class)->key;
        $mail->sentBy($editor)->to($recipients);

        return [
            // The first is the usual one. A text can also be there in other languages.
            'templates' => $key === null ? [] : app(EmailTemplateList::class)->usableBy($editor, $journal)
                ->filter(fn (EmailTemplate $template) => $template->email_key === $key || $template->alternate_to === $key)
                ->map(fn (EmailTemplate $template) => [
                    'key' => $template->email_key,
                    'name' => $template->text('name'),
                    'subject' => $template->text('subject'),
                    'body' => $template->text('body'),
                ])
                ->values()->all(),
            // In these languages it can be written.
            'variables' => collect($journal->formLocales())
                ->mapWithKeys(fn (string $locale) => [$locale => array_diff_key($mail->preview($locale), array_flip($later))])
                ->all(),
            // Those that can be inserted, with what they are
            'placeholders' => Variable::describe($mail::variables()),
        ];
    }
}
