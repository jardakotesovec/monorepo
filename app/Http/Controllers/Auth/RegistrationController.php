<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Accounts\RegisterUser;
use App\Auth\SignIn;
use App\Auth\StartPage;
use App\Enums\Role;
use App\Http\Requests\Auth\RegisterRequest;
use App\Localization\CountryNames;
use App\Models\Site;
use App\Orcid\OrcidSignIn;
use App\Queries\RegistrationOffer;
use App\Routing\Page;
use App\Support\CurrentJournal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class RegistrationController
{
    public function __construct(private CurrentJournal $journal, private OrcidSignIn $orcid) {}

    public function create(Request $request): View|RedirectResponse
    {
        $journal = $this->journal->get();

        if ($request->user() !== null) {
            return redirect()->to(Page::here('registered'));
        }

        // Its team can sign in, others have nothing to do here.
        if ($journal?->enabled === false) {
            return redirect()->to(Page::here('login'));
        }

        if (! RegistrationOffer::isOpen($journal)) {
            return view('auth.message', [
                'title' => __('user.register'),
                'message' => __('user.register.registrationDisabled'),
                'links' => [Page::linkToSignIn()],
            ]);
        }

        return view('auth.register', [
            'journal' => $journal,
            'site' => Site::current(),
            'groups' => RegistrationOffer::groups($journal),
            'needsConsent' => $journal !== null && RegistrationOffer::hasPrivacyStatement($journal),
            'countries' => CountryNames::all(),
            'source' => $source = Page::local($request->query('source')),
            // Who has an account already chooses the roles there.
            'loginSource' => $source ?? parse_url($this->profileUrl(), PHP_URL_PATH).'#roles',
            'orcid' => $journal === null ? null : $this->orcid->offer($journal, 'register', $request),
            'suggested' => $this->orcid->waiting()['profile'] ?? [],
        ]);
    }

    public function store(RegisterRequest $request, RegisterUser $register, SignIn $signIn): RedirectResponse|View
    {
        $journal = $this->journal->get();
        abort_unless($request->user() === null && RegistrationOffer::isOpen($journal), 403, __('user.register.registrationDisabled'));

        $user = $register->handle(
            [...$request->account(), 'interests' => $request->interests()],
            $journal,
            $request->chosenGroups(),
            $request->boolean('emailConsent'),
        );

        $this->orcid->giveTo($user);

        if ($user->disabled) {
            return view('auth.message', [
                'title' => __('user.login.registrationPendingValidation'),
                'message' => $user->disabled_reason,
                'links' => [Page::linkToSignIn()],
            ]);
        }

        $signIn->handle($user, withPassword: true);

        return redirect()->away(Page::local($request->input('source')) ?? Page::here('registered'));
    }

    public function done(Request $request): View
    {
        $journal = $this->journal->get();
        $hasWork = $journal !== null && $request->user()->accessIn($journal)
            ->hasRole(Role::Manager, Role::SectionEditor, Role::Assistant, Role::Reviewer);

        return view('auth.registered', [
            'journal' => $journal,
            'profileUrl' => $this->profileUrl(),
            'submissionsUrl' => $hasWork ? StartPage::of($request->user(), $journal) : null,
        ]);
    }

    private function profileUrl(): string
    {
        return url(($this->journal->get()->path ?? 'index').'/user/profile');
    }
}
