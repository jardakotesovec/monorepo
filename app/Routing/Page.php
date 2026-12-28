<?php

namespace App\Routing;

use App\Access\JournalPermission;
use App\Enums\Role;
use App\Enums\WorkflowStage;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Models\Site;
use App\Models\User;
use App\Support\CurrentJournal;
use Illuminate\Support\Str;

/**
 * Addresses of pages that every journal has and the site as a whole has too,
 * e.g. signing in. Their routes are defined twice, as journal.{name} and
 * site.{name}.
 */
final class Page
{
    /**
     * In this journal, or on the site if it is null.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function of(?Journal $journal, string $name, array $parameters = []): string
    {
        return $journal === null
            ? route("site.$name", $parameters)
            : route("journal.$name", ['journal' => $journal, ...$parameters]);
    }

    /**
     * Where the reader is now.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function here(string $name, array $parameters = []): string
    {
        return self::of(app(CurrentJournal::class)->get(), $name, $parameters);
    }

    /** @return array{url: string, text: string} for the view auth.message */
    public static function linkToSignIn(): array
    {
        return ['url' => self::here('login'), 'text' => __('user.login')];
    }

    /** The name of the journal or site as a link in HTML, to stand in a text. */
    public static function linkToHome(): string
    {
        $journal = app(CurrentJournal::class)->get();

        return '<a href="'.e(url($journal->path ?? '/')).'">'.e((string) ($journal->name ?? Site::current()->name())).'</a>';
    }

    /** Where a reviewer reads the submission and writes the review. */
    public static function review(Journal $journal, ReviewAssignment $review): string
    {
        return url("$journal->path/reviewer/submission/$review->submission_id")."?reviewId=$review->id";
    }

    /**
     * An editor, an author and a reviewer see the same submission on different pages.
     *
     * @param  WorkflowStage|null  $stage  the one to open, which may be over. The present one if it is null
     */
    public static function submission(Journal $journal, int $id, User $reader, ?WorkflowStage $stage = null): string
    {
        $access = $reader->accessIn($journal);
        $query = '?'.http_build_query(array_filter([
            'workflowSubmissionId' => $id,
            'workflowMenuKey' => $stage ? 'workflow_'.Str::camel($stage->configured()->name) : null,
        ]));

        return match (true) {
            $access->has(JournalPermission::UseEditorialTools) => url("$journal->path/dashboard/editorial").$query,
            $access->hasRole(Role::Reviewer) && ! $access->hasRole(Role::Author) => url("$journal->path/reviewer/submission/$id"),
            default => url("$journal->path/dashboard/mySubmissions").$query,
        };
    }

    /** Where an article is read, or before it is online, previewed by its authors and editors. */
    public static function article(Journal $journal, Publication $publication): string
    {
        return url("$journal->path/article/view/$publication->submission_id/version/$publication->id");
    }

    /**
     * An address from outside, if it is a path on this site. Everything a
     * browser could take for another site gives null. Redirect with away(): the
     * path begins at the root of the server, not of the application.
     */
    public static function local(mixed $address): ?string
    {
        return is_string($address) && preg_match('~^/(?![/\\\\])[^\\\\\x00-\x1F]*$~D', $address) ? $address : null;
    }
}
