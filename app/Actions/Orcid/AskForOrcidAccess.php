<?php

namespace App\Actions\Orcid;

use App\Mail\Orcid\RequestOrcidScopeUpdate;
use App\Models\Contributor;
use App\Models\ReviewAssignment;
use App\Models\User;
use App\Orcid\OrcidSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Asks somebody, whose iD the journal knows, for the permission to add their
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
                ->from($settings->journal->contact_email, $settings->journal->contact_name));
        });
    }
}
