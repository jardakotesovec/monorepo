<?php

namespace Pkp\Core\Activity;

use BackedEnum;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\ReviewerRecommendation;
use Pkp\Core\Support\Html;
use Pkp\Core\Support\Localized;

/**
 * What exactly was changed, for the events that keep the old and the new value:
 * corrections of a review and the response of the authors.
 *
 * Any event can store such a list in its field `data`:
 *
 *     ['changes' => [['labelKey' => 'submission.event.field.authorResponse', 'old' => '…', 'new' => '…']]]
 */
final class EventChanges
{
    private const array AUTHOR_RESPONSE = [SubmissionLogEvent::AuthorResponseSubmitted, SubmissionLogEvent::AuthorResponseModified];

    public static function exist(?BackedEnum $event): bool
    {
        return in_array($event, [
            SubmissionLogEvent::ReviewRecommendationModified, SubmissionLogEvent::ReviewCommentsModified,
            SubmissionLogEvent::ReviewFormResponseModified, SubmissionLogEvent::ReviewCompetingInterestsModified,
            ...self::AUTHOR_RESPONSE,
        ], true);
    }

    /** @return list<array{label: string, before: string|null, after: string|null}> with rich text */
    public static function of(EventLogEntry $entry): array
    {
        return match ($entry->event_type) {
            SubmissionLogEvent::ReviewRecommendationModified => self::recommendation($entry),
            SubmissionLogEvent::ReviewCommentsModified => [
                self::change(__('editor.review.reviewerComments'), $entry->reviewer_comments_old, $entry->reviewer_comments_new),
            ],
            SubmissionLogEvent::ReviewCompetingInterestsModified => [
                self::change(__('reviewer.competingInterests'), $entry->reviewer_old_competing_interests, $entry->reviewer_new_competing_interests),
            ],
            SubmissionLogEvent::ReviewFormResponseModified => self::formResponses($entry),
            default => array_map(self::field(...), array_values($entry->data['changes'] ?? [])),
        };
    }

    /**
     * @param  array<string, mixed>  $change
     * @return array{label: string, before: string|null, after: string|null}
     */
    private static function field(array $change): array
    {
        [$before, $after] = [$change['old'] ?? null, $change['new'] ?? null];
        $locales = array_keys(self::byLocale($before) + self::byLocale($after));

        return self::change(
            $change['label'] ?? __($change['labelKey'] ?? ''),
            ...array_map(fn (mixed $value) => count($locales) > 1 ? self::inAllLanguages($value) : self::text($value), [$before, $after]),
        );
    }

    /** Each text under the name of its language, because any of them can be the one that was changed. */
    private static function inAllLanguages(mixed $value): ?string
    {
        $texts = self::byLocale($value);

        return $texts === [] ? null : implode('', array_map(
            fn (string $locale, mixed $text) => '<p><strong>'.e(Languages::name($locale)).'</strong></p>'.$text,
            array_keys($texts),
            $texts,
        ));
    }

    /** @return array<string, mixed> the texts of a map from locale to text */
    private static function byLocale(mixed $value): array
    {
        return is_array($value) && ! array_is_list($value) ? array_filter($value, fn (mixed $text) => $text !== null && $text !== '') : [];
    }

    /** @return list<array{label: string, before: string|null, after: string|null}> */
    private static function recommendation(EventLogEntry $entry): array
    {
        [$before, $after] = [$entry->reviewer_recommendation_old_id, $entry->reviewer_recommendation_new_id];
        $names = ReviewerRecommendation::query()->findMany(array_filter([$before, $after]))->keyBy('reviewer_recommendation_id');

        return [self::change(
            __('editor.review.reviewerRecommendation'),
            $before === null ? null : $names->get($before)?->title->best(),
            $after === null ? null : $names->get($after)?->title->best(),
        )];
    }

    /** @return list<array{label: string, before: string|null, after: string|null}> */
    private static function formResponses(EventLogEntry $entry): array
    {
        $before = $entry->review_form_response_old ?? [];
        $after = $entry->review_form_response_new ?? [];

        return array_map(fn (int|string $id) => self::change(
            Html::text($after[$id]['question'] ?? $before[$id]['question'] ?? ''),
            self::answer($before[$id] ?? []),
            self::answer($after[$id] ?? []),
        ), array_keys($after + $before));
    }

    /** @param array<string, mixed> $response */
    private static function answer(array $response): ?string
    {
        $options = $response['possibleResponses'] ?? [];

        return self::text($options === []
            ? $response['answer'] ?? null
            : array_map(fn ($index) => $options[$index] ?? null, $response['selectedResponses'] ?? []));
    }

    /** Lists are joined; a map from locale to text gives the text for the reader. */
    private static function text(mixed $value): ?string
    {
        return match (true) {
            $value === null, $value === [] => null,
            is_array($value) && array_is_list($value) => implode(', ', array_filter($value, is_scalar(...))),
            is_array($value) => (string) new Localized($value),
            default => (string) $value,
        };
    }

    /** @return array{label: string, before: string|null, after: string|null} */
    private static function change(string $label, ?string $before, ?string $after): array
    {
        return [
            'label' => $label,
            'before' => $before === null ? null : Html::clean($before),
            'after' => $after === null ? null : Html::clean($after),
        ];
    }
}
