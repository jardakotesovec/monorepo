# Decisions: files

The rules for one file are in `Pkp\Core\Access\SubmissionFileRules`, what happens to it in `Pkp\Core\Actions\Files`.

## What happens to files

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 20 | Versions of a publication can share the file of a galley. Replacing it changes the published version too | The older versions get their own copy first, with images and style sheets | A published version must not change | fix | `SeparateSharedGalleys` |
| 21 | Deleting a file deletes its copies in later stages, through a foreign key (04 Q2) | The copies stay | They have a life of their own | fix | `DeleteSubmissionFile` |
| 22 | Before a file is deleted from the disk, only the present files of others are looked at | Their earlier revisions too | They would point to nothing | fix | `StoredFiles::deleteUnused()` |
| 23 | Files on the disk are moved and deleted before it is certain that the database is saved | Deleted after the commit. If saving fails, the new file is removed and the upload can be used again | | fix | `StoredFiles`, `Uploads` |

## Downloads and public files

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 46 | The list of files of a stage downloads as `{id}.zip`, whatever the list (U36 A12) | Named after the list too, e.g. `12-submission-files.zip` | Several archives of a submission had the same name | fix | `SubmissionFileContentController` |
| 47 | A library file downloads under the name of the file that was uploaded, with a code for the type it had then | The same, but with the code of its present type, e.g. `article-PER.pdf` | The type is on the screen | choice | `LibraryFile::downloadName()` |
| 48 | "Contracts" is offered as a type for library files | Only for files that have it already, in a journal and on a server. A press offers it, [omp 344](../../shared-core/decisions/omp.md). The API still accepts it | As U39 describes | choice | `libraryFileTypes.js` |
| 49 | A file above the limit of the server is refused after it was sent, without a reason (U36 A21) | The interface knows the limit and refuses it before, with the reason | | fix | `Uploads::maxSize()`, `site.maxUploadSize` |

## Kept as it is

- An archive is written to the temporary directory and then sent. A streaming package (`maennchen/zipstream-php`) would save the space.
