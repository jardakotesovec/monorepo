<?php

namespace Pkp\Core\Publications;

use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\Publication;
use Pkp\Core\Support\Html;

/** What the texts of a submitted article need: a title, and an abstract as the application and its section want it. */
final readonly class TextRules
{
    private const array LIMITED = [
        'abstract' => 'publication.abstract.wordCountLong',
        'plain_language_summary' => 'publication.plainLanguageSummary.wordCountLong',
    ];

    public function check(Publication $publication, ProblemList $problems): void
    {
        $locale = $publication->submission->locale;

        if (blank($publication->title->in($locale))) {
            $problems->add("title.$locale", __('validator.required'));
        }

        if ($this->needsAbstract($publication) && blank($publication->abstract->in($locale))) {
            $problems->add("abstract.$locale", __('validator.required'));
        }

        if ($limit = $this->wordLimit($publication)) {
            foreach (self::LIMITED as $field => $message) {
                foreach ($publication->getAttribute($field)->all() as $language => $text) {
                    if (($count = $this->words($text)) > $limit) {
                        $problems->add(str($field)->camel()->append(".$language")->value(), __($message, ['limit' => $limit, 'count' => $count]));
                    }
                }
            }
        }
    }

    public function needsAbstract(Publication $publication): bool
    {
        return ApplicationDefinition::current()->section()->asksForAbstracts && ($publication->section?->needsAbstract() ?? true);
    }

    /** Null if there is none. */
    public function wordLimit(Publication $publication): ?int
    {
        return $publication->section?->abstractLimit();
    }

    private function words(string $html): int
    {
        return count(preg_split('/\s+/u', Html::text($html), flags: PREG_SPLIT_NO_EMPTY) ?: []);
    }
}
