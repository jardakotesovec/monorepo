# API changes: email

`…` is `/api/v2/journals/{journal}`.

| Old | New |
|---|---|
| `GET mailables` | `GET …/emails`. Without emails that are switched off in the settings |
| `GET mailables/{id}` | `GET …/emails/{key}`, e.g. `REVIEW_REQUEST`. `variables` is `[{name, description}]`, `sentBy` and `sentTo` are names of roles, empty for the system |
| `GET emailTemplates` | `GET …/emailTemplates?email=&isCustomized=&search=&page=&perPage=` |
| `GET emailTemplates/{key}` | `GET …/emailTemplates/{key}` |
| `POST emailTemplates` | `POST …/emailTemplates` `{"alternateTo", "name", "subject", "body", "userGroupIds"}`. The key is made from the name |
| `PUT emailTemplates/{key}` | `PATCH …/emailTemplates/{key}` |
| `DELETE emailTemplates/{key}` | `DELETE …/emailTemplates/{key}`: deletes an additional template, resets an installed one |
| `DELETE emailTemplates/restoreDefaults` | `POST …/emailTemplates/reset` `{"deleteAdditional": false}`. The keys are in `data.keys` |
| `POST _email` `{"userGroupIds", "subject", "body", "copy"}` | `POST …/bulkEmails` `{"userGroupIds", "subject", "body", "copyToSender"}`: 202 with `data.count` |
| | `GET …/bulkEmails/recipients?userGroupIds[]=`: `data.count` |

`isCustomized` replaces `id !== null`. `userGroupIds` is `null` when everybody who works on submissions can use the template, `[]` when only managers can.
