<?php

namespace App\Http\Controllers\Site;

use App\Enums\PaymentType;
use App\Http\Controllers\Site\Concerns\FindsArticles;
use App\Payments\Access;
use App\Queries\Articles;
use App\Website\HtmlGalley;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Payments\RequestPayment;
use Pkp\Core\Localization\Dates;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Website\FileViewers;
use Pkp\Core\Website\Head;

/** The full text of an article: in a page around it, on another site, or as a download. */
final readonly class ArticleGalleyController
{
    use FindsArticles;

    public function __construct(private Access $access, private FileViewers $viewers) {}

    public function show(Request $request, Journal $journal): View|RedirectResponse|Response
    {
        $publication = $this->findArticle($request, $journal);
        $galley = $this->findGalley($request, $publication);

        if ($redirect = $this->redirectToAddress($request, $publication, $galley)) {
            return $redirect;
        }

        if ($refusal = $this->refuse($this->access->toGalley($galley, $request->user(), $request->ip()), $publication)) {
            return $refusal;
        }

        if ($galley->isRemote()) {
            return redirect()->away($galley->remote_url);
        }

        $viewer = $this->viewers->for($galley->submissionFile->file->mimetype);

        if ($viewer === null) {
            return redirect()->to($galley->downloadUrl());
        }

        $current = $publication->submission->currentPublication;
        $isOutdated = $publication->isPublished() && $current?->isPublished() && ! $publication->is($current);

        return view($viewer->view(), [
            'galley' => $galley,
            // Search engines read the page of the article, which leads here.
            'head' => Head::page(HtmlGalley::titleOf($galley))->noIndex(),
            'title' => $publication->fullTitle(),
            'backUrl' => $publication->url(),
            'downloadUrl' => $galley->downloadUrl(),
            'fileUrl' => $galley->downloadUrl(inline: true),
            'notice' => $isOutdated ? __('submission.outdatedVersion', [
                'datePublished' => Dates::long($publication->date_published, $journal),
                'urlRecentVersion' => $current->url(),
            ]) : null,
        ]);
    }

    /** Asks to pay for the article. The payment has a page of its own. */
    public function buy(Request $request, Journal $journal, string $address, RequestPayment $requestPayment, Articles $articles): RedirectResponse
    {
        $publication = $articles->find($journal, $address);
        abort_unless($publication?->isPublished() ?? false, 404);

        $price = $this->access->of($request, $journal)->toArticle($publication->loadMissing('issue'))->articlePrice;

        if ($price === null) {
            return redirect()->to($publication->url())->with('error', __('payment.error.nothingToPay'));
        }

        $payment = $requestPayment->handle($journal, $request->user(), PaymentType::PurchaseArticle, $publication->submission_id, $price, $publication->url());

        return redirect()->to(url("$journal->path/payment/pay/$payment->id"));
    }
}
