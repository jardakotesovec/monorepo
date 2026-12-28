<?php

namespace App\Http\Controllers\Site;

use App\Auth\StartPage;
use App\Enums\Role;
use App\Models\Journal;
use App\Models\Section;
use App\Models\Site;
use App\Models\User;
use App\Routing\Page;
use App\Support\CurrentJournal;
use App\Website\Head;
use App\Website\PrivacyStatement;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** What a journal says about itself, and the little that the site says. */
final readonly class AboutController
{
    public function __construct(private CurrentJournal $journal) {}

    public function journal(Journal $journal): View
    {
        return view('pages.about', [
            'head' => Head::page(__('about.aboutContext'))->description($journal->description->isEmpty() ? $journal->about : $journal->description),
            'journal' => $journal,
        ]);
    }

    public function submissions(Request $request, Journal $journal): View
    {
        $access = $request->user()?->accessIn($journal);
        $isEditor = $access !== null && ($access->isSiteAdmin || $access->hasRole(Role::Manager, Role::SectionEditor));
        $sections = $journal->sections()
            ->unless($isEditor, fn (Builder $sections) => $sections->active()->where('editor_restricted', 0))
            ->orderBy('seq')->orderBy('section_id')
            ->get();

        return view('pages.submissions', [
            'head' => Head::page(__('about.submissions')),
            'journal' => $journal,
            'isOpen' => ! $journal->disable_submissions && $sections->contains('is_inactive', false),
            'sections' => $sections->reject(fn (Section $section) => $section->policy->isEmpty()),
            'submitUrl' => url("$journal->path/submission"),
            'privacyStatement' => PrivacyStatement::of($journal),
            'invitation' => $this->invitation($journal, $request->user()),
        ]);
    }

    /** How to begin a submission, with links. */
    private function invitation(Journal $journal, ?User $user): string
    {
        $link = fn (string $key, string $url) => '<a href="'.e($url).'">'.e(__("about.onlineSubmissions.$key")).'</a>';

        if ($user !== null) {
            $newSubmission = $link('newSubmission', url("$journal->path/submission"));

            return StartPage::dashboard($user, $journal) === null
                ? "$newSubmission."
                : __('about.onlineSubmissions.submissionActions', [
                    'newSubmission' => $newSubmission,
                    'viewSubmissions' => $link('viewSubmissions', url("$journal->path/submissions")),
                ]);
        }

        return __($journal->disable_user_reg ? 'about.onlineSubmissions.loginRequired' : 'about.onlineSubmissions.registrationRequired', [
            'login' => $link('login', Page::of($journal, 'login', ['source' => parse_url(url("$journal->path/submission"), PHP_URL_PATH)])),
            'register' => $link('register', Page::of($journal, 'register')),
        ]);
    }

    public function contact(Journal $journal): View
    {
        $people = array_filter([
            'about.contact.principalContact' => array_filter([
                'name' => $journal->contact_name,
                'affiliation' => $journal->contact_affiliation->best(),
                'phone' => $journal->contact_phone,
                'email' => $journal->contact_email,
            ], filled(...)),
            'about.contact.supportContact' => array_filter([
                'name' => $journal->support_name,
                'phone' => $journal->support_phone,
                'email' => $journal->support_email,
            ], filled(...)),
        ]);

        return view('pages.contact', [
            'head' => Head::page(__('about.contact')),
            'address' => $journal->mailing_address,
            'people' => $people,
        ]);
    }

    public function privacy(): View
    {
        $statement = PrivacyStatement::of($this->journal->get() ?? Site::current());
        abort_if($statement->isEmpty(), 404);

        return view('pages.text', [
            'head' => Head::page(__('manager.setup.privacyStatement')),
            'title' => __('manager.setup.privacyStatement'),
            'text' => $statement,
        ]);
    }

    public function software(): View
    {
        $journal = $this->journal->get();

        return view('pages.text', [
            'head' => Head::page(__('about.aboutSoftware')),
            'title' => __('about.aboutSoftware'),
            'text' => $journal === null
                ? __('about.aboutOJSSite', ['ojsVersion' => config('ojs.version')])
                : __('about.aboutOJSJournal', ['ojsVersion' => config('ojs.version'), 'contactUrl' => e(url("$journal->path/about/contact"))]),
        ]);
    }
}
