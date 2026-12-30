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
     * Install the texts, or bring them up to date. An email without a
     * translation gets no row, so it is sent in another language.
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
     * @return array{email_key: string, locale: string, name: string, subject: string, body: string}|null
     */
    private function text(string $key, array $messages, string $locale): ?array
    {
        [$name, $subject, $body] = $messages;
        $subject = DefaultText::get($subject, $locale, self::RENAMED_VARIABLES);
        $body = DefaultText::get($body, $locale, self::RENAMED_VARIABLES);

        return $subject === null || $body === null ? null : [
            'email_key' => $key,
            'locale' => $locale,
            'name' => DefaultText::get($name, $locale) ?? __($name),
            'subject' => $subject,
            'body' => $body,
        ];
    }
}
