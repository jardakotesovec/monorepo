<?php

namespace Pkp\Core\Http\Controllers\Site;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Pkp\Core\Models\Context;
use Pkp\Core\Queries\Masthead;
use Pkp\Core\Website\Head;

/**
 * Who makes the context, and who did earlier. A context can have a text of its
 * own instead of the lists.
 */
final readonly class MastheadController
{
    public function __construct(private Masthead $masthead) {}

    public function current(Context $context): View
    {
        $year = now()->year - 1;

        return view('pages.masthead', [
            'head' => Head::page(__('common.editorialMasthead')),
            'roles' => $context->enable_enrollment_masthead ? $this->masthead->current($context) : collect(),
            'reviewers' => $context->enable_enrollment_masthead && $context->enable_enrollment_masthead_reviewers ? $this->masthead->reviewers($context, $year) : collect(),
            'reviewersOf' => $year,
            'text' => $context->enable_enrollment_masthead ? null : $context->editorial_history,
            'historyUrl' => $context->enable_enrollment_masthead ? url("$context->path/about/editorialHistory") : null,
        ]);
    }

    public function history(Context $context): View|RedirectResponse
    {
        if (! $context->enable_enrollment_masthead) {
            return $this->moved($context);
        }

        return view('pages.masthead-history', [
            'head' => Head::page(__('common.editorialHistory'))->description(__('common.editorialHistory.page.description')),
            'roles' => $this->masthead->history($context),
            'text' => $context->editorial_history,
        ]);
    }

    public function moved(Context $context): RedirectResponse
    {
        return redirect()->to(url("$context->path/about/editorialMasthead"));
    }
}
