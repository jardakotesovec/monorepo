# Permissions

## The model

A **role** (`Pkp\Core\Enums\Role`) is one of eight fixed kinds: site administrator,
manager, section editor, assistant, author, reviewer, reader, subscription
manager.

A **user group** is a role as a journal names it: "Copyeditor" is an assistant
who works in the copyediting stage. A user has a user group for a period of time.

A **stage assignment** puts a user on a submission in one of their user groups.

A **permission** is something that can be allowed. There are two kinds, because
they are asked about two different things:

| | Asked about | Comes from |
|---|---|---|
| `ContextPermission` | a journal | the user's active roles in it |
| `SubmissionPermission` | a submission, optionally one stage of it | assignments and reviews |

`Pkp\Core\Access\PermissionMatrix` lists the permissions of every role. It is the one
file to read to learn who may do what.

## Working out the answer

`$user->accessIn($journal)` and `$user->accessTo($submission)`:

1. A journal permission holds if any active role of the user has it.
   `ManageSettings` and `ManageUsers` also need "permit settings" on the group.
   `ViewCounterReports` is only asked for while the journal or the site keeps
   the COUNTER reports. Otherwise they are public.
2. A site administrator has every journal permission in every journal.
3. An assignment gives the submission permissions of its role in the stages of
   its user group, as long as the user still has that role.
   "Recommend only" takes away `Decide` and `Publish` and gives `Recommend`,
   which no role has by itself; without "can change metadata" there is no
   `EditMetadata`. Somebody who has one assignment with this limit and one
   without it has both `Decide` and `Recommend`, and decides.
4. A role with `AccessAllSubmissions` (managers) has its submission permissions
   everywhere, without being assigned. Being assigned takes nothing away,
   except with "recommend only", which does the same to them as to an editor.
5. An active review gives `View` and `Discuss`, and `ViewAuthorIdentity` unless
   the review is double anonymous. A double-anonymous review also takes away what
   would show the authors in another way
   (`PermissionMatrix::WITHHELD_FROM_ANONYMOUS_REVIEWER`), whatever other role
   the person has, and also if somebody else assigned them as an editor or
   assistant. Editors who do not review the submission know everybody.
6. Conflict of interest: an author never handles or unmasks the reviews of their
   own submission. A manager who is author or reviewer of a submission does not
   decide on it either, unless somebody else assigned them to it as an editor.
   Both count also after the role in the journal has ended.
7. Whoever works in production keeps the submission when it is done.

## Using it

`$user->can('delete', $file)` is Laravel's: it takes the name of an action and asks
the policy. `$user->accessTo($submission)->has(S::ManageFiles)` is ours: it takes a
permission and looks whether the user was given it. Policies ask the second, everything
else asks the first where it can.

**Routes** name an ability of a policy:

    Route::patch('{category}', 'update')->can('update', 'category');

A route for everybody has the middleware `public`. A route on which users only
reach their own things (profile, notifications) has `own`. A test fails when a
route has none of these. `RouteAccessTest` tries the routes that are not below a
submission as people with each role: add a new route to the list of those who
may use it. For submissions `SubmissionAccessTest` (in OJS `Workflow\AccessTest`)
has all routes. The tests that all applications share are in `Pkp\Core\Testing`:
`ChecksRouteAccess`, `ChecksSubmissionAccess`, and `ChecksHiddenWork` for what readers
must not find of a work that is not online. In OJS `SubmissionMatrixTest` is a table
of what matters most, tried with valid data by everybody from guest to administrator.

**Policies** (`app/Policies`) translate an ability into a permission and add what
depends on the thing itself:

    public function delete(User $user, Submission $submission): bool
    {
        $access = $user->accessTo($submission);

        return $access->has(SubmissionPermission::Delete)
            || ($submission->isDraft() && $access->isAuthor());
    }

The rules for files are many, and lists need them as a query, too. They are in
`SubmissionFileRules` (`$user->fileRulesFor($submission)`), and `SubmissionFilePolicy`
passes its answers on. They have methods like `canView($file)`, since those are
finished answers, not permissions.

Policies ask for permissions, not for roles: if a rule seems to need one, a permission
is missing. They look at a role only where the rule is about the role itself, e.g. that
only reviewers have reviews to write, or who may change a participant who is a manager.

**Resources** report abilities to the client as `can`. The Vue interface shows a
button if `can` says so and knows nothing about roles.

**Visibility** is a permission too. Who reviews (`ViewReviewerIdentity`) and who
wrote (`ViewAuthorIdentity`) is decided in the API resource, so no endpoint can
forget it. A `Field` can name the ability needed to see it with `visibleTo()`.

### Every way to the text of an article

A new rule about who can read a galley has to hold on all of them:

| | Asks |
|---|---|
| its page, the download, the pictures in it, the padlock beside its link | `App\Payments\Access` |
| the API and the archive of submission files, also for authors | `Pkp\Core\Access\SubmissionFileRules` |
| the API of a version, with the file and the address of a galley on another site | `Pkp\Galleys\GalleyResource` |
| the search API | `App\Http\Resources\Search\SearchResultResource` |
| the sitemap | `App\Publications\FilesOfArticles` |
| JATS, on the page and for harvesters | `App\Jats\ArticleBody`, `FullText` of the plugin `oai-jats` |
| the set of open articles for harvesters | `App\Oai\DriverSet` |

## Extending it

A plugin defines an enum with permissions of its own, and grants them in `boot()`. For routes and resources it makes an
ability of it, which also looks at the thing itself:

    $this->grant(FundingPermission::ConfirmGrants, Role::Manager, Role::SectionEditor);

    Gate::define('confirmGrants', function (User $user, Submission $submission) {
        $access = $user->accessTo($submission);

        // Not who wrote or reviews it, although they are an editor.
        return $access->has(FundingPermission::ConfirmGrants) && ! $access->hasStake;
    });

As with the permissions of the application, an editor has it for the submissions they are assigned to, and a manager for
all. `$user->accessIn($journal)->has(…)` is for what does not belong to a submission.
