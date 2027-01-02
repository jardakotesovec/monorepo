<?php

namespace App\Http\Controllers\Api\Publications;

use App\Actions\Publications\PublishArticle;
use App\Http\Resources\Publications\ArticlePublishingResource;
use App\Http\Resources\Publications\ArticleVersionResource;
use App\Payments\Access;
use Illuminate\Http\Request;
use Pkp\Core\Actions\Publications\UnpublishPublication;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Http\Resources\Publications\PublicationResource;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\ProblemList;
use Pkp\Core\Publications\PublishingCheck;

/** Whether an article can go online, and doing it. */
final readonly class ArticlePublishingController
{
    public function __construct(private PublishingCheck $check, private Access $payments) {}

    public function show(Request $request, Journal $context, Submission $submission, Publication $publication): ArticlePublishingResource
    {
        return new ArticlePublishingResource($publication, ...$this->check($publication, $request->user()));
    }

    /** Publish it, or schedule it for its issue. */
    public function publish(Request $request, Journal $context, Submission $submission, Publication $publication, PublishArticle $publish): ArticleVersionResource
    {
        $this->check->stop($publication, $this->check($publication, $request->user())['problems']);
        $publish->handle($publication, $request->user());

        return new ArticleVersionResource($publication->fresh(PublicationResource::relations()));
    }

    public function unpublish(Request $request, Journal $context, Submission $submission, Publication $publication, UnpublishPublication $unpublish): ArticleVersionResource
    {
        $unpublish->handle($publication, $request->user());

        return new ArticleVersionResource($publication->fresh(PublicationResource::relations()));
    }

    /**
     * What stands in the way of an article: the reasons of the core and of plugins, then those of a journal.
     *
     * @return array{problems: ProblemList, warnings: ProblemList}
     */
    private function check(Publication $publication, User $user): array
    {
        $found = $this->check->check($publication->load(PublicationResource::relations()), $user);

        if ($publication->version_stage === VersionStage::UnderReview && ! $publication->submission->reviewRounds()->where('publication_id', $publication->id)->exists()) {
            $found['problems']->add('reviewRoundIds', __('publication.required.pmurReview'));
        }

        if ($this->payments->isFeeDue($publication->submission)) {
            $found['problems']->add('publicationFee', __('editor.article.payment.publicationFeeNotPaid'));
        }

        // Who can publish a version but not change it needs somebody else to say where it appears.
        if ($publication->issue_assignment === null && $user->cannot('update', $publication) && $publication->submission->context->issues()->exists()) {
            $found['problems']->add('issueAssignment', __('publication.required.issueAssignment'));
        }

        return $found;
    }
}
