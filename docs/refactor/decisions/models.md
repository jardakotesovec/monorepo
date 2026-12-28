# Decisions: rules inside the models

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | The order of issues without a manual position depends on the database | They come before the others, newest first | A new issue should not be hidden at the end of the archive, and the order must be the same on every database | choice | `Issue::ordered()` |
| 2 | Empty parts of an issue's name leave stray punctuation | Empty parts are left out. If nothing is switched on, volume, number and year are used | An issue always has a readable name | fix | `Issue::identification()` |
| 4 | A review without a due date can count as overdue | It is never overdue | Without a date there is nothing to miss | fix | `ReviewAssignment::status()` |
