<?php

namespace App\Http\Resources;

use App\Models\UserNotification;
use App\Notifications\NotificationAddress;
use App\Notifications\NotificationText;
use App\Notifications\NotificationTypes;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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
            'journal' => $this->journal ? [
                'id' => $this->journal->id,
                'path' => $this->journal->path,
                'name' => (string) $this->journal->name,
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
