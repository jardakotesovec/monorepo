# API changes: activity log, notifications

`…` is `/api/v2/journals/{journal}`. There were pages and grids for these, but no public endpoints.

| Old | New |
|---|---|
| Grid `submission-event-log-grid-handler`: history of a submission | `GET …/submissions/{submission}/activity` with `page`, `perPage` |
| The same grid: view an email | `GET …/submissions/{submission}/activity/emails/{email}` |
| Grid `submission-review-event-log-grid-handler`: what was changed in a review | `GET …/submissions/{submission}/activity/events/{event}/changes` |
| Grid `submission-file-event-log-grid-handler`: history of a file | `GET …/submissions/{submission}/files/{file}/activity`, not in pages |
| Entry about an upload: download | `fileUrl` of the entry, `null` when the file is gone |
| Information Center of a submission, tab "Notes" | `GET`, `POST …/submissions/{submission}/notes` `{"text"}`; `DELETE …/submissions/{submission}/notes/{note}` |
| Information Center of a file, tab "Notes" | The same under `…/submissions/{submission}/files/{file}/notes`. `meta.sourceNotes` has the notes on the file it was copied from |
| Grid `task-notifications-grid-handler`: tasks of the user | `GET …/me/notifications` with `page`, `perPage`, `isRead`. `url` is the page to open |
| Number in the page header | `GET …/me/notifications/unreadCount` |
| Grid: mark as read, mark as new | `PATCH …/me/notifications` `{"isRead": true, "ids": [1, 2]}`, all without `ids`. For one: `PATCH …/me/notifications/{id}` `{"isRead": true}` |
| Grid: delete | `DELETE …/me/notifications/{id}` |
| Profile, tab "Notifications" | `GET` and `PATCH …/me/notificationPreferences`, e.g. `{"newTask": "app"}`. Those of plugins have its name in front, `funding:reportDue` |
| `/{journal}/notification/unsubscribe?validate=…&id=…` | `/{journal}/unsubscribe?token=…`. The old address redirects |
