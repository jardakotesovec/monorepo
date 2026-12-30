<?php

namespace Pkp\Core\Routing;

use Illuminate\Support\Str;
use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Support\CurrentContext;

/**
 * Addresses of pages that every context has and the site as a whole has too,
 * e.g. signing in. Their routes are defined twice, as context.{name} and
 * site.{name}.
 */
final class Page
{
    /**
     * In this context, or on the site if it is null.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function of(?Context $context, string $name, array $parameters = []): string
    {
        return $context === null
            ? route("site.$name", $parameters)
            : route("context.$name", ['context' => $context, ...$parameters]);
    }

    /**
     * Where the reader is now.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function here(string $name, array $parameters = []): string
    {
        return self::of(app(CurrentContext::class)->get(), $name, $parameters);
    }

    /** @return array{url: string, text: string} for the view auth.message */
    public static function linkToSignIn(): array
    {
        return ['url' => self::here('login'), 'text' => __('user.login')];
    }

    /** The name of the context or site as a link in HTML, to stand in a text. */
    public static function linkToHome(): string
    {
        $context = app(CurrentContext::class)->get();

        return '<a href="'.e(url($context->path ?? '/')).'">'.e((string) ($context->name ?? Site::current()->name())).'</a>';
    }

    /** Where a reviewer reads the submission and writes the review. */
    public static function review(Context $context, ReviewAssignment $review): string
    {
        return url("$context->path/reviewer/submission/$review->submission_id")."?reviewId=$review->id";
    }

    /**
     * An editor, an author and a reviewer see the same submission on different pages.
     *
     * @param  WorkflowStage|null  $stage  the one to open, which may be over. The present one if it is null
     */
    public static function submission(Context $context, int $id, User $reader, ?WorkflowStage $stage = null): string
    {
        $access = $reader->accessIn($context);
        $query = '?'.http_build_query(array_filter([
            'workflowSubmissionId' => $id,
            'workflowMenuKey' => $stage ? 'workflow_'.Str::camel($stage->configured()->name) : null,
        ]));

        return match (true) {
            $access->has(ContextPermission::UseEditorialTools) => url("$context->path/dashboard/editorial").$query,
            $access->hasRole(Role::Reviewer) && ! $access->hasRole(Role::Author) => url("$context->path/reviewer/submission/$id"),
            default => url("$context->path/dashboard/mySubmissions").$query,
        };
    }

    /** From the preview of a work back to where its reader works on it. Null for those who do not, e.g. who takes care of subscriptions. */
    public static function workflow(Submission $submission, ?User $reader): ?string
    {
        $page = match (true) {
            $reader?->can('viewWorkflow', $submission) => 'editorial',
            $reader?->can('follow', $submission) => 'mySubmissions',
            default => null,
        };

        return $page === null ? null : url("{$submission->context->path}/dashboard/$page")."?workflowSubmissionId=$submission->id";
    }

    /** Where an article is read, or before it is online, previewed by its authors and editors. */
    public static function article(Context $context, Publication $publication): string
    {
        return url("$context->path/".ApplicationDefinition::current()->workPath()."/$publication->submission_id/version/$publication->id");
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
