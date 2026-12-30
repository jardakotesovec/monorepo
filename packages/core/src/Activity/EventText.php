<?php

namespace Pkp\Core\Activity;

use BackedEnum;
use Carbon\CarbonInterface;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Support\Localized;

/** What an entry of the history says, in the language of the reader. Plain text. */
final readonly class EventText
{
    public function __construct(private CurrentContext $context) {}

    public function of(EventLogEntry $entry): string
    {
        if ($entry->is_translated) {
            return (string) $entry->message;
        }

        $parameters = [...array_filter($entry->data ?? [], is_scalar(...)), 'dateLogged' => $this->date($entry->date_logged)];

        foreach (EventLogEntry::fieldDefinitions() as $name => $field) {
            $value = $entry->getAttribute($name);
            $parameters[$field->jsonName()] = match (true) {
                $value instanceof Localized => (string) $value,
                $value instanceof CarbonInterface => $this->date($value),
                $value instanceof EditorialTaskType => $value->label(),
                $value instanceof BackedEnum => $value->value,
                is_array($value) => '',
                default => $value,
            };
        }

        $text = __($entry->message ?? 'submission.event.general.defaultEvent', $parameters);

        // "… added by jdoe (Section editor)": managers can do it without a role in the submission.
        return blank($parameters['userGroupName'] ?? null) ? str_replace(' ()', '', $text) : $text;
    }

    /** "Anna Editor", or "Sara Admin (acting as Anna Editor)". Null if it was the system or the account is gone. */
    public function actor(EventLogEntry $entry): ?string
    {
        $name = $entry->user?->name();
        $as = $entry->impersonatedUser?->name();

        return $name === null || $as === null || $name === $as
            ? $name ?? $as
            : __('submission.event.impersonation.userLabel', ['userName' => $name, 'impersonatedName' => $as]);
    }

    private function date(?CarbonInterface $date): string
    {
        return $date?->translatedFormat($this->context->get()?->date_format_short->best() ?? 'Y-m-d') ?? '';
    }
}
