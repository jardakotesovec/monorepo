<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Notifications\NotificationAddress;
use Pkp\Core\Notifications\NotificationText;
use Pkp\Core\Notifications\NotificationTypes;

/** @mixin UserNotification */
final class NotificationResource extends Resource
{
    public function toArray(Request $request): array
    {
        $text = new NotificationText($this->resource);

        return [
            'id' => $this->id,
            // "newTask", with the name of the plugin in front if it belongs to one.
            'type' => $this->type === null ? null : app(NotificationTypes::class)->nameOf($this->type),
            'createdAt' => $this->date_created->toIso8601String(),
            'isRead' => $this->date_read !== null,
            'text' => $text->text(),
            'title' => $text->title(),
            'context' => $this->context ? [
                'id' => $this->context->id,
                'path' => $this->context->path,
                'name' => (string) $this->context->name,
            ] : null,
            // What to open. Null if it is not there any more, or if there is nothing, as for a report.
            'about' => $this->owner ? [
                'type' => Str::camel(class_basename($this->owner)),
                /** @var int */
                'id' => $this->owner->getKey(),
                'submissionId' => $text->submissionId(),
            ] : null,
            // The page to open.
            'url' => new NotificationAddress($this->resource, $request->user())->url(),
        ];
    }
}
