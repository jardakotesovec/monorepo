<?php

namespace Pkp\Core\Installation;

use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Models\DefaultEmailTemplate;
use Pkp\Core\Models\Site;

/** The texts of all emails, installed once for each language of the site. */
final class EmailTexts
{
    /** Names of variables that some translations still use. */
    private const array RENAMED_VARIABLES = [
        '{$journalName}' => '{$contextName}',
        '{$journalUrl}' => '{$contextUrl}',
        '{$journalSignature}' => '{$contextSignature}',
        '{$journalAcronym}' => '{$contextAcronym}',
    ];

    /**
     * Install the texts, or bring them up to date. An email whose text has no
     * translation is sent in another language, see EmailTemplate::bestLocale().
     *
     * @param  list<string>  $locales
     */
    public function install(array $locales): void
    {
        foreach ($locales as $locale) {
            $rows = [];

            foreach (DefaultText::data('email_templates') as $key => $messages) {
                $rows[] = $this->text($key, $messages, $locale);
            }

            DefaultEmailTemplate::query()->upsert(array_values(array_filter($rows)), ['email_key', 'locale'], ['name', 'subject', 'body']);
        }
    }

    public function remove(string $locale): void
    {
        DefaultEmailTemplate::query()->where('locale', $locale)->delete();
    }

    /**
     * What is installed for an email. If there is no text to send, e.g. only a name in the one language of the site,
     * then what of() finds.
     *
     * @param  class-string<TemplateMail>  $mail
     * @param  Collection<int, DefaultEmailTemplate>  $installed
     * @return Collection<int, DefaultEmailTemplate>
     */
    public function withTextToSend(string $mail, Collection $installed): Collection
    {
        return $installed->contains(fn (DefaultEmailTemplate $text) => filled($text->body)) ? $installed : $this->of($mail);
    }

    /**
     * The texts of an email that are not installed: it comes from a plugin, or is new in this version.
     *
     * @param  class-string<TemplateMail>  $mail
     * @return Collection<int, DefaultEmailTemplate> in the languages of the site, and in English
     */
    public function of(string $mail): Collection
    {
        $type = MailType::of($mail);
        $messages = DefaultText::data('email_templates')[$type->key] ?? [$type->name, $type->subject, $type->body];

        if (in_array(null, $messages, true)) {
            return new Collection;
        }

        return new Collection(collect([...Site::current()->installed_locales, 'en'])->unique()
            ->map(fn (string $locale) => $this->text($type->key, $messages, $locale))->filter()
            ->map(fn (array $text) => new DefaultEmailTemplate($text))->values()->all());
    }

    /**
     * @param  array{string, string, string}  $messages
     * @return array{email_key: string, locale: string, name: string, subject: string, body: string}|null null if nothing is translated
     */
    private function text(string $key, array $messages, string $locale): ?array
    {
        [$name, $subject, $body] = $messages;
        $subject = DefaultText::get($subject, $locale, self::RENAMED_VARIABLES);
        $body = DefaultText::get($body, $locale, self::RENAMED_VARIABLES);
        $translatedName = DefaultText::get($name, $locale);
        $isComplete = $subject !== null && $body !== null;

        // One without the other would be no email, but the managers read the name in their language.
        return ! $isComplete && $translatedName === null ? null : [
            'email_key' => $key,
            'locale' => $locale,
            'name' => $translatedName ?? __($name),
            'subject' => $isComplete ? $subject : '',
            'body' => $isComplete ? $body : '',
        ];
    }
}
