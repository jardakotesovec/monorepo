# API changes: files

`…` is `/api/v2/journals/{journal}`. A file is sent to `POST …/uploads` first; `uploadId` is the id from the answer.

## Files of a submission

`{files}` is `…/submissions/{submission}/files`.

| Old | New |
|---|---|
| `GET submissions/{id}/files?fileStages[]=4&reviewRoundIds[]=1` | `GET {files}?fileStages[]=reviewFile&reviewRoundId=1`, also `reviewAssignmentId`, `galleyId`, `publicationId` |
| `GET submissions/{id}/files/review/{reviewId}` | For the reviewer `files` in `GET …/me/reviewAssignments/{ownReview}`. For editors `GET {files}?reviewAssignmentId=` |
| `POST submissions/{id}/files` (multipart) | `POST {files}` `{"uploadId", "fileStage", "genreId", …}`, depending on the stage with `reviewRoundId`, `reviewAssignmentId`, `galleyId`, `publicationId` or `parentFileId` |
| `GET`, `DELETE submissions/{id}/files/{fileId}` | `GET`, `DELETE {files}/{file}` |
| `PUT submissions/{id}/files/{fileId}` | `PATCH {files}/{file}` for the metadata |
| the same with a new file | `POST {files}/{file}/revisions` `{"uploadId"}` |
| `PUT submissions/{id}/files/{fileId}/copy` | `POST {files}/{file}/copies` `{"fileStage", "reviewRoundId"}`. The round has to be named |
| `GET submissions/{id}/files/{fileId}/download`, `file-api/download-file` | `GET {files}/{file}/content`, with `?inline=1` to show it |
| `file-api/download-all-files` | `GET {files}/archive` with the filters of the list |
| Dependent files grid | `GET {files}?parentFileId=` |
| Media files of a publication: list and add | `GET {files}?fileStages[]=media&publicationId=`, `POST {files}` with `variantType` |
| Media files: link variants | `PUT {files}/{file}/variant` `{"variantFileId": 5}`, `null` separates them |

`meta.canAddTo` of the list names those of the wanted `fileStages` to which the user can add a file, `meta.languages` the languages in which files can be described. Whether the text of a file can go to the editor is in `can.sendToEditor` of the submission.

## Library, genres, images

| Old | New |
|---|---|
| Grid `library-file-admin-grid-handler` | `GET`, `POST …/libraryFiles`; `GET`, `PATCH`, `DELETE …/libraryFiles/{id}`; `GET …/libraryFiles/{id}/content` |
| Grid `submission-documents-files-grid-handler` | The same under `…/submissions/{submission}/libraryFiles` |
| `/{journal}/libraryFiles/downloadPublic/{id}` | unchanged |
| Grid `genre-grid-handler` | `GET`, `POST …/genres`; `GET`, `PATCH`, `DELETE …/genres/{id}`; `PUT …/genres/order` `{"genreIds": []}`; `POST …/genres/restoreDefaults` |
| `POST _uploadPublicFile` | `POST …/publicImages` (multipart, `file`), for the texts of the site `POST /api/v2/site/publicImages`. The address is in `data.url` |
| `/public/journals/{id}/…`, `/public/site/…` | unchanged |
