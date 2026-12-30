<?php

namespace Pkp\Core\Http\Controllers\Auth;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Actions\Invitations\AcceptInvitation;
use Pkp\Core\Actions\Invitations\CloseInvitation;
use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Auth\SignIn;
use Pkp\Core\Auth\StartPage;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Http\Requests\Auth\NewAccountRequest;
use Pkp\Core\Invitations\Obstacle;
use Pkp\Core\Invitations\OpenInvitation;
use Pkp\Core\Localization\CountryNames;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Orcid\OrcidSignIn;
use Pkp\Core\Queries\RegistrationOffer;
use Pkp\Core\Routing\Page;
use Pkp\Core\Support\CurrentContext;

/** Where the links in invitations lead to. */
final readonly class InvitationController
{
    public function __construct(private CurrentContext $context, private OrcidSignIn $orcid, private Impersonation $impersonation) {}

    public function show(Request $request, SignIn $signIn): View|RedirectResponse
    {
        return $this->unlessClosed($request, function () use ($request, $signIn) {
            $open = $this->open($request);

            if ($open->invitation->type === InvitationType::ReviewerAccess) {
                return $this->goToReview($open, $request, $signIn);
            }

            return match ($open->obstacle()) {
                Obstacle::SignIn => redirect()->to(Page::here('login', ['source' => $request->getRequestUri()])),
                Obstacle::SignOut => $this->askToSignOut(),
                null => view('auth.invitation', [
                    'open' => $open,
                    'context' => $this->context->get(),
                    'countries' => $open->needsAccount() ? CountryNames::all() : [],
                    'key' => $this->key($request),
                    'orcid' => $this->mayConnectOrcid($open, $request) ? $this->orcid->offer($this->context->get(), 'invitation', $request) : null,
                ]),
            };
        });
    }

    public function accept(Request $request, AcceptInvitation $accept, SignIn $signIn): View
    {
        return $this->unlessClosed($request, function () use ($request, $accept, $signIn) {
            $open = $this->open($request);
            $isNew = $open->needsAccount();
            $account = $isNew ? app(NewAccountRequest::class)->account() : [];
            $mayConnectOrcid = $this->mayConnectOrcid($open, $request);
            $user = $accept->handle($open, $account, $request->boolean('emailConsent'));

            if ($mayConnectOrcid) {
                $this->orcid->giveTo($user);
            }

            if ($isNew) {
                // They have just chosen the password.
                $signIn->handle($user, withPassword: true);
            }

            return view('auth.message', [
                ...$this->thanks($open->invitation->type),
                'links' => [$this->wayOn($request)],
            ]);
        });
    }

    public function confirmDecline(Request $request): View
    {
        return $this->unlessClosed($request, fn () => view('auth.decline-invitation', [
            'invitation' => $this->toDecline($request),
            'key' => $this->key($request),
        ]));
    }

    public function decline(Request $request, CloseInvitation $close): View
    {
        return $this->unlessClosed($request, function () use ($request, $close) {
            $close->handle($this->toDecline($request), InvitationStatus::Declined);

            return view('auth.message', [
                'title' => __('invitation.decline.confirm.title'),
                'message' => __('account.invitationDeclined'),
                'links' => [$this->wayOn($request)],
            ]);
        });
    }

    /** The key is not enough for an account that is there: only its owner, signed in, gives it an iD, and only if it has none yet. */
    private function mayConnectOrcid(OpenInvitation $open, Request $request): bool
    {
        return $open->invitation->type === InvitationType::UserRoles
            && ($open->account === null || ($open->account->is($request->user()) && $this->impersonation->impersonatorId() === null && ! $open->account->hasVerifiedOrcid()));
    }

    private function open(Request $request): OpenInvitation
    {
        return OpenInvitation::find($this->context->get(), $request->integer('id'), $this->key($request), $request->user());
    }

    private function key(Request $request): string
    {
        $key = $request->input('key');

        return is_string($key) ? $key : '';
    }

    private function toDecline(Request $request): Invitation
    {
        $invitation = Invitation::findToDecline($this->context->get(), $request->integer('id'), $this->key($request));

        return $invitation->isOpen()
            ? $invitation
            : throw new StateConflict('invitation_closed', __('invitation.unavailable.description'));
    }

    /** One click from the mail to the review. */
    private function goToReview(OpenInvitation $open, Request $request, SignIn $signIn): View|RedirectResponse
    {
        $review = Page::review($this->context->get(), $open->reviewAssignment());

        switch ($open->obstacle()) {
            case Obstacle::SignOut:
                return $this->askToSignOut();

            case Obstacle::SignIn:
                return redirect()->to(Page::here('login', ['source' => parse_url($review, PHP_URL_PATH).'?'.parse_url($review, PHP_URL_QUERY)]));

            default:
                if ($request->user() === null) {
                    $signIn->handle($open->account, withPassword: false);
                }

                return redirect()->to($review);
        }
    }

    private function askToSignOut(): View
    {
        return view('auth.sign-out', [
            'title' => __('acceptInvitation.authorization.shouldBeAnonymous'),
            'message' => __('acceptInvitation.authorization.message'),
        ]);
    }

    /**
     * @param  Closure(): (View|RedirectResponse)  $answer
     */
    private function unlessClosed(Request $request, Closure $answer): View|RedirectResponse
    {
        try {
            return $answer();
        } catch (StateConflict $conflict) {
            return view('auth.message', [
                'title' => __('invitation.unavailable.title'),
                'message' => $conflict->getMessage(),
                'links' => [
                    $this->wayOn($request),
                    ...$request->user() === null && RegistrationOffer::isOpen($this->context->get()) ? [['url' => Page::here('register'), 'text' => __('user.register')]] : [],
                ],
            ]);
        }
    }

    /** @return array{url: string, text: string} */
    private function wayOn(Request $request): array
    {
        return $request->user() === null ? Page::linkToSignIn() : [
            'url' => StartPage::of($request->user(), $this->context->get()),
            'text' => __('common.continue'),
        ];
    }

    /** @return array{title: string, message: string} */
    private function thanks(InvitationType $type): array
    {
        return match ($type) {
            InvitationType::UserRoles => ['title' => __('acceptInvitation.modal.title'), 'message' => __('acceptInvitation.modal.message')],
            InvitationType::Registration => ['title' => __('user.login.activate'), 'message' => __('user.login.activated')],
            default => ['title' => __('invitation.header'), 'message' => __('account.invitationAccepted')],
        };
    }
}
