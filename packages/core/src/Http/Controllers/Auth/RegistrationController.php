<?php

namespace Pkp\Core\Http\Controllers\Auth;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Actions\Accounts\RegisterUser;
use Pkp\Core\Auth\SignIn;
use Pkp\Core\Auth\StartPage;
use Pkp\Core\Enums\Role;
use Pkp\Core\Http\Requests\Auth\RegisterRequest;
use Pkp\Core\Localization\CountryNames;
use Pkp\Core\Models\Site;
use Pkp\Core\Orcid\OrcidSignIn;
use Pkp\Core\Queries\RegistrationOffer;
use Pkp\Core\Routing\Page;
use Pkp\Core\Support\CurrentContext;

final readonly class RegistrationController
{
    public function __construct(private CurrentContext $context, private OrcidSignIn $orcid) {}

    public function create(Request $request): View|RedirectResponse
    {
        $context = $this->context->get();

        if ($request->user() !== null) {
            return redirect()->to(Page::here('registered'));
        }

        // Its team can sign in, others have nothing to do here.
        if ($context?->enabled === false) {
            return redirect()->to(Page::here('login'));
        }

        if (! RegistrationOffer::isOpen($context)) {
            return view('auth.message', [
                'title' => __('user.register'),
                'message' => __('user.register.registrationDisabled'),
                'links' => [Page::linkToSignIn()],
            ]);
        }

        return view('auth.register', [
            'context' => $context,
            'site' => Site::current(),
            'groups' => RegistrationOffer::groups($context),
            'needsConsent' => $context !== null && RegistrationOffer::hasPrivacyStatement($context),
            'countries' => CountryNames::all(),
            'source' => $source = Page::local($request->query('source')),
            // Who has an account already chooses the roles there.
            'loginSource' => $source ?? parse_url($this->profileUrl(), PHP_URL_PATH).'#roles',
            'orcid' => $context === null ? null : $this->orcid->offer($context, 'register', $request),
            'suggested' => $this->orcid->waiting()['profile'] ?? [],
        ]);
    }

    public function store(RegisterRequest $request, RegisterUser $register, SignIn $signIn): RedirectResponse|View
    {
        $context = $this->context->get();
        abort_unless($request->user() === null && RegistrationOffer::isOpen($context), 403, __('user.register.registrationDisabled'));

        $user = $register->handle(
            [...$request->account(), 'interests' => $request->interests()],
            $context,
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
        $context = $this->context->get();
        $hasWork = $context !== null && $request->user()->accessIn($context)
            ->hasRole(Role::Manager, Role::SectionEditor, Role::Assistant, Role::Reviewer);

        return view('auth.registered', [
            'context' => $context,
            'profileUrl' => $this->profileUrl(),
            'submissionsUrl' => $hasWork ? StartPage::of($request->user(), $context) : null,
        ]);
    }

    private function profileUrl(): string
    {
        return url(($this->context->get()->path ?? 'index').'/user/profile');
    }
}
