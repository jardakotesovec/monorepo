<?php

namespace App\Actions\Orcid;

use App\Enums\ContributorType;
use App\Exceptions\StateConflict;
use App\Mail\Orcid\CollectOrcid;
use App\Mail\Orcid\RequestOrcidAuthorization;
use App\Models\Contributor;
use App\Models\User;
use App\Orcid\OrcidSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Asks a contributor by email to confirm their ORCID iD. A second email makes the link in the first one invalid. */
final readonly class AskForOrcid
{
    /** @param User|null $sender null if the system asks */
    public function handle(Contributor $contributor, ?User $sender): void
    {
        if ($obstacle = $this->obstacle($contributor)) {
            throw $obstacle;
        }

        $publication = $contributor->publication;
        $submission = $publication->submission;
        $settings = OrcidSettings::active($submission->journal);

        DB::transaction(function () use ($contributor, $publication, $submission, $settings, $sender) {
            $contributor->update([
                'orcid_verification_requested' => true,
                'orcid_access_denied' => null,
                'orcid_email_token' => $token = Str::random(40),
            ]);

            $url = $settings->authorizationUrl('verify', ['token' => $token, 'state' => $publication->id, 'author_id' => $contributor->id]);
            $mail = $settings->isMember() ? new RequestOrcidAuthorization($submission, $url) : new CollectOrcid($submission, $url);

            Mail::to($contributor)->send($mail->sentBy($sender)->from($submission->journal->contact_email, $submission->journal->contact_name));
        });
    }

    /** Why this person cannot be asked. Null if they can. */
    public function obstacle(Contributor $contributor): ?StateConflict
    {
        $settings = OrcidSettings::active($contributor->publication->submission->journal);

        return match (true) {
            $settings === null => new StateConflict('orcid_disabled', __('api.orcid.403.orcidNotEnabled')),
            $contributor->contributor_type !== ContributorType::Person => new StateConflict('not_a_person', __('api.orcid.400.personOnly')),
            blank($contributor->email) => new StateConflict('email_missing', __('api.orcid.400.authorEmailRequired')),
            $contributor->hasVerifiedOrcid() && $contributor->hasOrcidAccess() => new StateConflict('orcid_verified', __('orcid.request.alreadyVerified')),
            default => null,
        };
    }
}
