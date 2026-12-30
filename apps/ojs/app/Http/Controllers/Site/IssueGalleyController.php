<?php

namespace App\Http\Controllers\Site;

use App\Enums\AccessReason;
use App\Enums\PaymentType;
use App\Events\ContentViewed;
use App\Models\Issue;
use App\Models\IssueGalley;
use App\Payments\Access;
use App\Payments\AccessDecision;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Payments\RequestPayment;
use Pkp\Core\Files\Download;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Routing\Page;
use Pkp\Core\Website\FileViewers;
use Pkp\Core\Website\Head;
use Symfony\Component\HttpFoundation\Response as AnyResponse;

/** A whole issue as one file. */
final readonly class IssueGalleyController
{
    private const string PDF = 'application/pdf';

    public function __construct(private Access $access, private FileViewers $viewers) {}

    /** A PDF opens in the page if a plugin shows it, everything else is saved. */
    public function show(Request $request, Journal $journal, string $address, string $galley): View|RedirectResponse|Response
    {
        $galley = $this->find($journal, $address, $galley);
        $issue = $galley->issue;

        if ($refusal = $this->refuse($request, $galley)) {
            return $refusal;
        }

        $viewer = $galley->file->file_type === self::PDF ? $this->viewers->for(self::PDF) : null;

        if ($viewer === null) {
            return redirect()->to($this->downloadUrl($galley));
        }

        return view($viewer->view(), [
            'galley' => $galley,
            'head' => Head::page(e("{$issue->identification()}, $galley->label"))->canonical(fn () => $galley->url()),
            'title' => $issue->identification(),
            'backUrl' => $issue->url(),
            'downloadUrl' => $this->downloadUrl($galley),
            'fileUrl' => "{$this->downloadUrl($galley)}?inline=1",
            'notice' => null,
        ]);
    }

    public function download(Request $request, Journal $journal, string $address, string $galley, Download $download): AnyResponse
    {
        $galley = $this->find($journal, $address, $galley);

        if ($refusal = $this->refuse($request, $galley)) {
            return $refusal;
        }

        if (Download::isBeginning($request)) {
            event(ContentViewed::issueGalley($journal, $galley->issue, $galley));
        }

        return $download->sendInParts($galley->file->setRelation('issue', $galley->issue)->path(), $galley->file->original_file_name, $galley->file->file_type, $request->boolean('inline'));
    }

    /** Asks to pay for the issue. The payment has a page of its own. */
    public function buy(Request $request, Journal $journal, string $address, RequestPayment $requestPayment): RedirectResponse
    {
        $issue = $journal->issues()->published()->whereUrlId($address)->firstOrFail()->setRelation('context', $journal);
        $price = $this->access->of($request, $journal)->toIssue($issue)->issuePrice;

        if ($price === null) {
            return redirect()->to($issue->url())->with('error', __('payment.error.nothingToPay'));
        }

        $payment = $requestPayment->handle($journal, $request->user(), PaymentType::PurchaseIssue, $issue->id, $price, $issue->url());

        return redirect()->to(url("$journal->path/payment/pay/$payment->id"));
    }

    private function find(Journal $journal, string $address, string $galley): IssueGalley
    {
        $issue = $journal->issues()->whereUrlId($address)->firstOrFail()->setRelation('context', $journal);
        $found = $issue->galleys()->whereUrlId($galley)->with('file')->firstOrFail();
        abort_if($found->file === null, 404);

        return $found->setRelation('issue', $issue);
    }

    private function refuse(Request $request, IssueGalley $galley): RedirectResponse|Response|null
    {
        $decision = $this->access->toIssueGalley($galley, $request->user(), $request->ip());

        return match (true) {
            $decision->granted => null,
            // That it exists is not public.
            $decision->reason === AccessReason::NotPublished => abort(404),
            $decision->reason === AccessReason::SignInRequired => redirect()->guest(Page::here('login')),
            default => $this->offer($galley->issue, $decision),
        };
    }

    private function offer(Issue $issue, AccessDecision $decision): Response
    {
        return response()->view('pages.issue-locked', [
            'head' => Head::page(e($issue->identification()))->noIndex(),
            'issue' => $issue,
            'decision' => $decision,
            'subscriptionsUrl' => route('context.about.subscriptions', $issue->context),
            'buyUrl' => url("{$issue->context->path}/issue/buy/{$issue->urlId()}"),
        ], 403);
    }

    private function downloadUrl(IssueGalley $galley): string
    {
        return url("{$galley->issue->context->path}/issue/download/{$galley->issue->urlId()}/{$galley->urlId()}");
    }
}
