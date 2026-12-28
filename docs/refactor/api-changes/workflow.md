# API changes: editorial workflow

`…` is `/api/v2/journals/{journal}`, `{s}` is `…/submissions/{submission}`. Stages, types and states are words, not numbers.

## Lists of editors

| Old | New |
|---|---|
| Views in the configuration of the dashboard page | `GET …/submissionViews`: `view`, `label`, `count` |
| Fields of the filter form in the configuration of the page | `GET …/submissionFilters`: `sections`, `categories`, `issues` and, for those who see all submissions, `editors`, each with `id` and `label` (categories also with `parentId` and `title`, their label is the whole way to them), and `plugins`, those of plugins: `name`, `label` and `options` with `value` and `label`. The `name` is the parameter of the lists, `funding:grants[]=confirmed` |
| `GET _submissions`, `_submissions/assigned`, `_submissions/reviews` | `GET …/submissions?view=reviewsOverdue`. Without `view` all the user can see |
| `_submissions/viewsCount` | in `GET …/submissionViews` |
| `searchPhrase` | `search`: words, the number of a submission, or a DOI |
| `sectionIds`, `categoryIds`, `issueIds`, `assignedTo`, `daysInactive` | the same as arrays (`sectionIds[]=1`), `editorIds[]` instead of `assignedTo` |
| `orderBy`, `orderDirection`, `count`, `offset` | `sort=-id` or `-lastActivityAt`, `perPage`, `page` |
| `DELETE _submissions?ids[]=` | `DELETE …/submissions` `{"ids": [1, 2]}`: drafts, all or none |
| `GET _submissions/reviewerAssignments` | `GET …/me/reviewAssignments`, see [review.md](review.md) |
| My submissions | `GET …/me/submissions`, `GET …/me/submissionViews`, see [publications.md](publications.md) |

## Decisions

| Old | New |
|---|---|
| `GET submissions/{id}/decisions` | `GET {s}/decisions` |
| `availableEditorialDecisions` in the submission | `GET {s}/possibleDecisions`: those of the present stage, with the reason if one is not possible |
| Page `decision/record/{id}?decision=2`: steps, recipients, templates, files | `GET {s}/possibleDecisions/{type}` |
| `POST submissions/{id}/decisions` with `decision: 2`, `actions[]` | `POST {s}/decisions` with everything in one body, see below |
| `PUT submissions/{id}/returnToDone` | `POST {s}/decisions` `{"decision": "returnToDone"}` |

```json
{
    "decision": "accept",
    "reviewRoundId": 12,
    "letters": {
        "authors": {"subject": "…", "body": "<p>…</p>", "uploadIds": [3], "submissionFileIds": [40], "libraryFileIds": [2]},
        "reviewers": {"subject": "…", "body": "…", "recipientIds": [7, 9]}
    },
    "fileIds": [41, 42],
    "requestFee": true
}
```

A letter in `GET {s}/possibleDecisions/{type}` also has `placeholders`: name and description of everything that can be inserted into it.

A letter that is left out is not sent. `letters.editors` is for a recommendation. 409 has the reason in `code`, e.g. `wrong_stage`.

## Participants

| Old | New |
|---|---|
| Participant grid: search for a user | `GET {s}/participantCandidates?userGroupId=&search=` |
| Participant grid: assign, with a message | `POST {s}/participants` `{"userGroupId", "userId", "recommendOnly", "canChangeMetadata", "message": {"title", "text", "templateId"}}`. The template says whether the message asks for work, see [decisions](../decisions/workflow.md) 28 |
| Participant grid: edit, delete | `PATCH`, `DELETE {s}/participants/{participant}` |
| Participant grid: notify | `POST {s}/tasks` with a discussion. `meta.can.discuss` says whether the user can |
| Participant grid: log in as | `can.impersonate` of a participant, then `POST users/{user}/impersonate` |

A participant has `initials` for the avatar.

## Tasks and discussions

| Old | New |
|---|---|
| `GET submissions/{id}/stages/{stageId}/tasks` | `GET {s}/tasks?stage=review` |
| `POST submissions/{id}/tasks` | `POST {s}/tasks` |
| `GET`, `PUT`, `DELETE submissions/{id}/tasks/{taskId}` | `GET`, `PATCH`, `DELETE {s}/tasks/{task}` |
| `PUT …/tasks/{taskId}/start`, `close`, `open` | `POST {s}/tasks/{task}/start`, `close`, `reopen` |
| `POST`, `DELETE …/tasks/{taskId}/notes` | `POST {s}/tasks/{task}/messages`, `DELETE {s}/tasks/{task}/messages/{note}` |
| History of a task | `GET {s}/tasks/{task}/activity` |
| `GET …/tasks/participants` | `GET {s}/taskCandidates?stage=` |
| `GET …/tasks/fromTemplate/{templateId}` | `GET {s}/taskTemplates?stage=`: all the user can use, with the due date. Placeholders stay in the text until the task is saved; send `templateId` with the new task |
| `editTaskTemplates` | `…/taskTemplates`: `GET`, `POST`, `GET`, `PATCH`, `DELETE {taskTemplate}`; filters `stage`, `type`, `search` |
| `GET editTaskTemplates/variables` | `GET …/taskTemplates/variables`: `name` and `description` of each |

`participants` was a list of objects. It is `participantIds` now, and `responsibleId` for a task. New files are `uploadIds`,
files of the submission `submissionFileIds`; on `PATCH` `removedFileIds` takes files off the first message.
