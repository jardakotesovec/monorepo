<?php

namespace Pkp\Core\Http\Controllers\Site;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Auth\StartPage;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Routing\Page;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Website\Head;
use Pkp\Core\Website\PrivacyStatement;

/** What a context says about itself, and the little that the site says. */
final readonly class AboutController
{
    public function __construct(private CurrentContext $context, private ApplicationDefinition $application) {}

    public function context(Context $context): View
    {
        return view('pages.about', [
            'head' => Head::page(__('about.aboutContext'))->description($context->description->isEmpty() ? $context->about : $context->description),
            'context' => $context,
        ]);
    }

    public function submissions(Request $request, Context $context): View
    {
        $access = $request->user()?->accessIn($context);
        $isEditor = $access !== null && ($access->isSiteAdmin || $access->hasRole(Role::Manager, Role::SectionEditor));
        $sections = $context->sections()
            ->unless($isEditor, fn (Builder $sections) => $sections->active()->where('editor_restricted', 0))
            ->orderBy('seq')->orderBy(Section::keyName())
            ->get();

        return view('pages.submissions', [
            'head' => Head::page(__('about.submissions')),
            'context' => $context,
            'isOpen' => ! $context->disable_submissions && (! $this->application->section()->isRequired || $sections->contains('is_inactive', false)),
            'sections' => $sections,
            'submitUrl' => url("$context->path/submission"),
            'privacyStatement' => PrivacyStatement::of($context),
            'invitation' => $this->invitation($context, $request->user()),
        ]);
    }

    /** How to begin a submission, with links. */
    private function invitation(Context $context, ?User $user): string
    {
        $link = fn (string $key, string $url) => '<a href="'.e($url).'">'.e(__("about.onlineSubmissions.$key")).'</a>';

        if ($user !== null) {
            $newSubmission = $link('newSubmission', url("$context->path/submission"));

            return StartPage::dashboard($user, $context) === null
                ? "$newSubmission."
                : __('about.onlineSubmissions.submissionActions', [
                    'newSubmission' => $newSubmission,
                    'viewSubmissions' => $link('viewSubmissions', url("$context->path/submissions")),
                ]);
        }

        return __($context->disable_user_reg ? 'about.onlineSubmissions.loginRequired' : 'about.onlineSubmissions.registrationRequired', [
            'login' => $link('login', Page::of($context, 'login', ['source' => parse_url(url("$context->path/submission"), PHP_URL_PATH)])),
            'register' => $link('register', Page::of($context, 'register')),
        ]);
    }

    public function contact(Context $context): View
    {
        $people = array_filter([
            'about.contact.principalContact' => array_filter([
                'name' => $context->contact_name,
                'affiliation' => $context->contact_affiliation->best(),
                'phone' => $context->contact_phone,
                'email' => $context->contact_email,
            ], filled(...)),
            'about.contact.supportContact' => array_filter([
                'name' => $context->support_name,
                'phone' => $context->support_phone,
                'email' => $context->support_email,
            ], filled(...)),
        ]);

        return view('pages.contact', [
            'head' => Head::page(__('about.contact')),
            'address' => $context->mailing_address,
            'people' => $people,
        ]);
    }

    public function privacy(): View
    {
        $statement = PrivacyStatement::of($this->context->get() ?? Site::current());
        abort_if($statement->isEmpty(), 404);

        return view('pages.text', [
            'head' => Head::page(__('manager.setup.privacyStatement')),
            'title' => __('manager.setup.privacyStatement'),
            'text' => $statement,
        ]);
    }

    public function software(): View
    {
        $context = $this->context->get();

        return view('pages.text', [
            'head' => Head::page(__('about.aboutSoftware')),
            'title' => __('about.aboutSoftware'),
            'text' => $context === null
                ? __('about.aboutOJSSite', ['ojsVersion' => config('pkp.version')])
                : __('about.aboutOJSJournal', ['ojsVersion' => config('pkp.version'), 'contactUrl' => e(url("$context->path/about/contact"))]),
        ]);
    }
}
