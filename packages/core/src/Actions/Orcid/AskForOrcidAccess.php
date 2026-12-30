<?php

namespace Pkp\Core\Actions\Orcid;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Pkp\Core\Mail\Orcid\RequestOrcidScopeUpdate;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;
use Pkp\Core\Orcid\OrcidSettings;

/**
 * Asks somebody, whose iD the context knows, for the permission to add their
 * work to the record: a contributor for the article, a reviewer for a review.
 * Nobody is asked again within a month.
 */
final readonly class AskForOrcidAccess
{
    public function handle(Contributor|ReviewAssignment $for, OrcidSettings $settings): void
    {
        /** @var Contributor|User|null $person */
        $person = $for instanceof Contributor ? $for : $for->reviewer;

        if (blank($person?->email) || ($person instanceof User && $person->disabled)
            || ! Cache::add('orcid-access:'.$person->getTable().':'.$person->getKey(), true, now()->addMonth())) {
            return;
        }

        $isContributor = $for instanceof Contributor;

        DB::transaction(function () use ($for, $settings, $person, $isContributor) {
            $person->update(['orcid_email_token' => $token = Str::random(40)]);
            $url = $settings->authorizationUrl('updateScope', [
                'token' => $token,
                'itemId' => $isContributor ? $for->publication_id : $for->id,
                'itemType' => $isContributor ? 'work' : 'review',
                'userId' => $person->getKey(),
                'userIdType' => $isContributor ? 'author' : 'user',
            ]);

            Mail::to($person)->send(new RequestOrcidScopeUpdate($isContributor ? $for->publication->submission : $for->submission, $url)
                ->from($settings->context->contact_email, $settings->context->contact_name));
        });
    }
}
