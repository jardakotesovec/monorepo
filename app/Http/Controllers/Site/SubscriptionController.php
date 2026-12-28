<?php

namespace App\Http\Controllers\Site;

use App\Actions\Subscriptions\BuySubscription;
use App\Actions\Subscriptions\PaySubscription;
use App\Enums\PaymentType;
use App\Enums\PublishingMode;
use App\Exceptions\StateConflict;
use App\Http\Requests\Subscriptions\SubscribeRequest;
use App\Models\Journal;
use App\Models\OpenPayment;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use App\Models\User;
use App\Payments\Fees;
use App\Payments\PaymentMethods;
use App\Website\Head;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** What the journal offers to subscribers, and the subscriptions of the reader. */
final readonly class SubscriptionController
{
    public function __construct(private PaymentMethods $methods) {}

    public function offer(Journal $journal, Fees $fees): View
    {
        $this->abortUnlessSold($journal);

        return view('pages.subscriptions', [
            'head' => Head::page(__('about.subscriptions')),
            'journal' => $journal,
            'types' => $this->types($journal)->groupBy(fn (SubscriptionType $type) => $this->kind($type)),
            // Otherwise readers write to the contact.
            'canBuy' => $this->methods->of($journal) !== null,
            'articlePrice' => $fees->of($journal, PaymentType::PurchaseArticle),
            'issuePrice' => $fees->of($journal, PaymentType::PurchaseIssue),
        ]);
    }

    public function index(Request $request, Journal $journal): View
    {
        $this->abortUnlessSold($journal);

        return view('pages.my-subscriptions', [
            'head' => Head::page(__('user.subscriptions.mySubscriptions'))->noIndex(),
            'journal' => $journal,
            'subscriptions' => $this->subscriptionsOf($request->user(), $journal)->latest('subscription_id')->get()
                ->groupBy(fn (Subscription $subscription) => $this->kind($subscription->type)),
            'offered' => $this->types($journal)->map($this->kind(...))->unique()->all(),
            'canPay' => $this->methods->of($journal) !== null,
        ]);
    }

    /** @param string $kind individual or institutional */
    public function create(Request $request, Journal $journal, string $kind): View|RedirectResponse
    {
        $this->abortUnlessSold($journal);

        if ($this->methods->of($journal) === null) {
            return redirect()->route('journal.about.subscriptions', $journal)->with('error', __('payment.error.notConfigured'));
        }

        $current = $kind === 'individual' ? $this->subscriptionsOf($request->user(), $journal)->individual()->first() : null;

        if ($current && ! $current->isReplaceable()) {
            return redirect()->route('subscriptions.index', $journal)->with('error', __('user.subscriptions.form.subscriptionExists'));
        }

        $types = $this->types($journal)->filter(fn (SubscriptionType $type) => $this->kind($type) === $kind);
        abort_if($types->isEmpty(), 404);

        return view('subscriptions.subscribe', [
            'journal' => $journal,
            'kind' => $kind,
            'types' => $types->mapWithKeys(fn (SubscriptionType $type) => [$type->id => "$type->name – {$type->format->label()}, {$type->durationText()}, {$type->price()}"])->all(),
            'chosenType' => $request->integer('type') ?: $current->type_id ?? ($types->count() === 1 ? $types->first()->id : null),
            'membership' => $current?->membership,
            'needsMembership' => $types->contains(fn (SubscriptionType $type) => $type->membership),
            'needsNetwork' => $types->contains(fn (SubscriptionType $type) => $type->format->includesOnlineAccess()),
        ]);
    }

    public function store(SubscribeRequest $request, Journal $journal, string $kind, BuySubscription $buy): RedirectResponse
    {
        $this->abortUnlessSold($journal);

        return $this->continue($journal, fn () => $buy->handle(
            $journal, $request->user(), $request->type(), $request->validated('membership'), $request->institution(), null,
        ));
    }

    /** Pay for another period, or for a subscription that was not paid yet. */
    public function pay(Request $request, Journal $journal, int $subscription, PaySubscription $pay): RedirectResponse
    {
        $found = $this->subscriptionsOf($request->user(), $journal)->findOrFail($subscription);

        return $this->continue($journal, fn () => $pay->handle($journal, $request->user(), $found, null));
    }

    /** @param callable(): ?OpenPayment $ask null if it costs nothing */
    private function continue(Journal $journal, callable $ask): RedirectResponse
    {
        try {
            $payment = $ask();
        } catch (StateConflict $conflict) {
            return redirect()->route('subscriptions.index', $journal)->with('error', $conflict->getMessage());
        }

        return $payment === null
            ? redirect()->route('subscriptions.index', $journal)->with('status', __('user.subscriptions.saved'))
            : redirect()->route('payment.show', [$journal, $payment]);
    }

    private function abortUnlessSold(Journal $journal): void
    {
        abort_unless($journal->publishing_mode === PublishingMode::Subscription, 404);
    }

    /** @return Collection<int, SubscriptionType> */
    private function types(Journal $journal): Collection
    {
        return $journal->subscriptionTypes()->getQuery()->publiclyOffered()->orderBy('type_id')->get();
    }

    private function kind(SubscriptionType $type): string
    {
        return $type->institutional ? 'institutional' : 'individual';
    }

    /** @return Builder<Subscription> */
    private function subscriptionsOf(User $user, Journal $journal): Builder
    {
        return Subscription::query()->where('journal_id', $journal->id)->where('user_id', $user->id)
            ->with(['type', 'institutionalSubscription.institution']);
    }
}
