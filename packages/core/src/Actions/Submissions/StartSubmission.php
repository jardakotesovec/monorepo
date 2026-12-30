<?php

namespace Pkp\Core\Actions\Submissions;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Actions\Accounts\AssignRole;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\SubmissionStarted;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Submissions\StartOptions;

/**
 * Begins a draft with its first version. Whoever starts it as an author is its
 * first contributor.
 */
final readonly class StartSubmission
{
    /** Taken over from the account, if they have a text in a language of the submission. */
    private const array FROM_ACCOUNT = ['given_name', 'family_name', 'preferred_public_name', 'biography'];

    /** Only ORCID itself can confirm an iD, so everything about the confirmation goes along. */
    private const array ORCID = [
        'orcid', 'is_orcid_verified', 'orcid_access_token', 'orcid_access_scope', 'orcid_refresh_token', 'orcid_access_expires_on',
    ];

    public function __construct(private AssignRole $assignRole, private AccessResolver $access) {}

    /**
     * @param  UserGroup  $group  the role in which the user submits, see StartOptions. They get it if they do not have it
     * @param  array<string, string>  $title  by language
     */
    public function handle(Context $context, User $user, UserGroup $group, ?Section $section, string $locale, array $title = [], array $attributes = []): Submission
    {
        if ($obstacle = new StartOptions($context, $user)->obstacle()) {
            throw $obstacle;
        }

        return DB::transaction(function () use ($context, $user, $group, $section, $locale, $title, $attributes) {
            $this->enrol($user, $group);

            $submission = $context->submissions()->create([
                ...$attributes,
                'locale' => $locale,
                'stage_id' => WorkflowStage::first(),
                'status' => SubmissionStatus::Queued,
                'submission_progress' => 'start',
                'date_last_activity' => now(),
                'last_modified' => now(),
            ]);
            $publication = $submission->publications()->create([
                'status' => PublicationStatus::Queued,
                Section::keyName() => $section?->id,
                'title' => $title,
                'last_modified' => now(),
            ]);

            if ($group->role_id === Role::Author) {
                $publication->update(['primary_contact_id' => $this->addAsContributor($user, $publication, $context, $locale)->id]);
            }

            $submission->update(['current_publication_id' => $publication->id]);

            StageAssignment::create([
                'submission_id' => $submission->id,
                'user_group_id' => $group->id,
                'user_id' => $user->id,
                'date_assigned' => now(),
                'recommend_only' => $group->recommend_only,
                // Until it is submitted.
                'can_change_metadata' => true,
            ]);
            $this->access->forget();

            SubmissionStarted::dispatch($submission, $user);

            return $submission;
        });
    }

    private function enrol(User $user, UserGroup $group): void
    {
        if ($user->memberships()->active()->where('user_group_id', $group->id)->exists()) {
            return;
        }

        if ($group->role_id !== Role::Author || ! $group->permit_self_registration) {
            throw new StateConflict('not_an_author', __('api.submissions.400.invalidSubmitAs'));
        }

        $this->assignRole->handle($user, $group);
    }

    private function addAsContributor(User $user, Publication $publication, Context $context, string $locale): Contributor
    {
        $languages = array_unique([$locale, ...$context->submissionMetadataLocales()]);
        $texts = array_map(
            fn (string $field) => Arr::only($user->getAttribute($field)->all(), $languages),
            array_combine(self::FROM_ACCOUNT, self::FROM_ACCOUNT),
        );

        if (blank($texts['given_name'][$locale] ?? null)) {
            // Both names from the same language.
            $source = $user->given_name->bestLocale($locale);
            $texts['given_name'][$locale] = $user->given_name->in($source ?? '') ?? $user->username;
            $texts['family_name'][$locale] = $user->family_name->in($source ?? '');
        }

        $contributor = $publication->contributors()->create([
            ...$texts,
            ...array_map(fn (string $field) => $user->getAttribute($field), array_combine(self::ORCID, self::ORCID)),
            'email' => $user->email,
            'country' => $user->country,
            'url' => $user->url,
        ]);
        $contributor->roles()->attach($context->contributorRoles()
            ->where('contributor_role_identifier', ContributorRoleType::Author)
            ->orderBy('contributor_role_id')->limit(1)->pluck('contributor_role_id'));

        if (! $user->affiliation->isEmpty()) {
            $contributor->affiliations()->create(['name' => [
                ...Arr::only($user->affiliation->all(), $languages),
                $locale => $user->affiliation->in($locale) ?? $user->affiliation->best($locale),
            ]]);
        }

        return $contributor;
    }
}
