# What 3.6 has got since the atlas was made

The atlas of the e2e project is of 2026-07-26. This is what the reference (2026-12-23) has beyond it, in the form of the atlas, so that
make.php puts it into the lists of OMP and OPS. Compared by name: handlers of `pages/` and `controllers/` with their
operations, endpoints of the API, emails, jobs, commands, plugins, keys of the configuration, and the properties of the schemas.
Not compared: what changed inside of something that kept its name, and single controls of the screens.

| Number | Has it | Spec | What it is |
|---|---|---|---|
| NEW-001 | omp ops | U36 | `GET submissions/{id}/files/{fileId}/download`: a file by the API (`PKPSubmissionFileController`) |
| NEW-002 | omp | U28 | `GET submissions/{id}/files/review/{reviewId}`: the files of a review by the API (`PKPSubmissionFileController`) |
| NEW-003 | omp | U27 | `submissions/{id}/reviewAssignments/{reviewId}` of the API: GET, PUT, PUT consider (`ReviewAssignmentController`) |
| NEW-004 | omp | U27 | `GET, PUT submissions/{id}/reviewAssignments/{reviewId}/review`: read a review, and correct it as an editor (`ReviewAssignmentController`) |
| NEW-005 | omp | U26 | `PUT reviews/{id}/{roundId}/authorResponse/{responseId}/confirmation`: confirm the response of an author (`PKPReviewController`) |
| NEW-006 | omp | U28 | `peerReviews` of the API: open reviews of a submission and their summary, for readers. The atlas has it for OJS only (`PeerReviewController`) |
| NEW-007 | omp ops | U43 | Funding statement of a publication: form, setting `fundingStatement` of the context (`PKPFundingStatementForm`) |
| NEW-008 | omp | U40 | Thema subjects: setting `thema` (off, beside free text, required), suggestions among the subjects (`VocabController`, `Thema`) |
| NEW-009 | omp ops | U38 | Log: "view" shows what a change of a field was, before and after (`SubmissionEventLogGridHandler::viewGenericSubmissionChange`) |
| NEW-010 | omp | U38 | Log: window with the old and the new text of a review, its form, competing interests and recommendation (`SubmissionReviewEventLogGridHandler`) |
| NEW-011 | omp | U27 | Cancelling and unassigning are two things, each with an email of its own: `REVIEW_CANCEL` and `REVIEWER_UNASSIGN` |
| NEW-012 | omp ops | U42 | Each author of a citation with an ORCID iD is looked up in a job of its own, at a limited rate (`OrcidAuthorJob`) |
| NEW-013 | omp ops | U42 | Command that looks up the metadata of existing citations in bulk, and shows how far it is (`tools/citationLookup.php`) |
| NEW-014 | omp | U49 | A publication keeps name, publisher, place and code of the press from the day of publishing (`HasContextIdentityMetadata`) |
| NEW-015 | omp | U49 | Command that writes these again for books that were published before (`tools/stampIdentityMetadata.php`) |
| NEW-016 | omp ops | U49 | A publication keeps name, abbreviation, publisher's place and main language of its context (`contextName` and others) |
| NEW-017 | omp ops | U07 | The masthead made from the roles can be switched off, and reviewers on it switched on (`enableEnrollmentMasthead`, `enableEnrollmentMastheadReviewers`) |
| NEW-018 | omp ops | U04 | Setting of the site `orcidCustomRedirectBaseUrl`: another address to which ORCID sends people back |
| NEW-019 | omp ops | U61 | `log_audit` of the configuration: a log of sign-ins, permissions, settings and plugins (`AuditLog`) |
| NEW-020 | omp ops | U15 | `opensearch_debug` of the configuration |
| NEW-021 | omp ops | U38 | The log keeps who acted for whom while signed in as somebody else (`impersonatedUserId`) |
| NEW-022 | ops | U46 | A galley says whether the text editor made it and how many versions its file has (`generatedFrom`, `revisionCount`) |
