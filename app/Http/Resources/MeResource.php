<?php

namespace App\Http\Resources;

use App\Access\JournalAccess;
use App\Access\JournalPermission;
use App\Actions\Publications\LookUpReferences;
use App\Auth\Impersonation;
use App\Auth\PasswordConfirmation;
use App\Enums\IdentifiedKind;
use App\Enums\MetadataRequirement;
use App\Enums\PublishingMode;
use App\Files\Uploads;
use App\Identifiers\PublicIdentifiers;
use App\Localization\DateFormats;
use App\Localization\Languages;
use App\Models\Journal;
use App\Models\Site;
use App\Models\User;
use App\Orcid\OrcidSettings;
use App\Support\CurrentJournal;
use App\Website\PrivacyStatement;
use BackedEnum;
use Illuminate\Http\Request;

/** @mixin User */
final class MeResource extends Resource
{
    public function toArray(Request $request): array
    {
        $journal = app(CurrentJournal::class)->get();
        $access = $this->resource->accessIn($journal);
        $impersonator = app(Impersonation::class)->impersonator();

        return [
            'id' => $this->id,
            'username' => $this->username,
            'name' => $this->resource->name(),
            'email' => $this->email,
            'initials' => $this->resource->initials(),
            /** @var list<string> */
            'locales' => $this->locales ?? [],
            // Whether the administration asks for the password before it lets the user in.
            'mustConfirmPassword' => ! app(PasswordConfirmation::class)->isValid(),
            'mustChangePassword' => (bool) $this->must_change_password,
            'impersonator' => $impersonator ? ['id' => $impersonator->id, 'name' => $impersonator->name(), 'initials' => $impersonator->initials()] : null,
            // Of this journal only. The interface decides by permissions; roles are for choosing a start page.
            'isSiteAdmin' => $access->isSiteAdmin,
            /** @var list<string> */
            'roles' => array_map($this->enum(...), $access->roles),
            'permissions' => $this->permissions($access, $journal),
            'site' => $this->site(),
            'journal' => $journal ? $this->journal($journal) : null,
            'journals' => $this->journals()->map(fn (Journal $journal) => [
                'id' => $journal->id,
                'path' => $journal->path,
                'name' => (string) $journal->name,
            ])->values(),
        ];
    }

    /**
     * Accounts are the same in all journals. Names are written in the languages of the site.
     */
    private function site(): array
    {
        $site = Site::current();

        return [
            'name' => (string) $site->title,
            'url' => url('/'),
            'primaryLocale' => $site->primary_locale,
            'locales' => $languages = $this->languages($site->locales()),
            'formLocales' => $languages,
            'timeZone' => config('app.timezone'),
            'minPasswordLength' => $site->min_password_length,
            'maxUploadSize' => Uploads::maxSize(),
            ...$this->dateFormats(DateFormats::of(null)),
        ];
    }

    private function journal(Journal $journal): array
    {
        return [
            'id' => $journal->id,
            'path' => $journal->path,
            'name' => (string) $journal->name,
            'url' => url($journal->path),
            'privacyUrl' => PrivacyStatement::of($journal)->isEmpty() ? null : url("$journal->path/about/privacy"),
            'primaryLocale' => $journal->primary_locale,
            'locales' => $this->languages($journal->locales()),
            'formLocales' => $this->languages($journal->formLocales()),
            'timeZone' => config('app.timezone'),
            ...$this->dateFormats(DateFormats::of($journal)),
            // What the forms show in a language for which the journal chose none.
            'usualDateFormats' => collect($journal->formLocales())->mapWithKeys(fn (string $locale) => [$locale => $this->dateFormats(DateFormats::usual($locale))]),
            'features' => $this->features($journal),
        ];
    }

    /**
     * @param  array{date_short: string, date_long: string, time: string, datetime_short: string, datetime_long: string}  $formats
     * @return array<string, string>
     */
    private function dateFormats(array $formats): array
    {
        return [
            'dateFormatShort' => $formats['date_short'],
            'dateFormatLong' => $formats['date_long'],
            'timeFormat' => $formats['time'],
            'datetimeFormatShort' => $formats['datetime_short'],
            'datetimeFormatLong' => $formats['datetime_long'],
        ];
    }

    /** @return list<string> */
    private function permissions(JournalAccess $access, ?Journal $journal): array
    {
        $permissions = array_map(fn (BackedEnum $permission) => $permission->value, $access->permissions());

        // Everybody can have them then. The page with the form is a part of the statistics.
        if ($journal?->hasPublicCounterReports() && $access->has(JournalPermission::ViewStatistics)) {
            $permissions[] = JournalPermission::ViewCounterReports->value;
        }

        return array_values(array_unique($permissions));
    }

    /**
     * What the journal uses. The interface leaves out the rest.
     *
     * @return array<string, bool>
     */
    private function features(Journal $journal): array
    {
        return [
            'submissions' => ! $journal->disable_submissions,
            'announcements' => $journal->enable_announcements,
            'comments' => $journal->enable_public_comments,
            'bulkEmails' => in_array($journal->id, Site::current()->enable_bulk_emails, true),
            // Whether the masthead lists who has a role with this mark. Reviewers have a choice of their own.
            'enrollmentMasthead' => $journal->enable_enrollment_masthead,
            'enrollmentMastheadReviewers' => $journal->enable_enrollment_masthead_reviewers,
            'dois' => $journal->enable_dois && $journal->enabled_doi_types !== [],
            // Subscriptions are also sold without payments: by letter.
            'payments' => $usesPayments = $journal->payments_enabled || $journal->publishing_mode === PublishingMode::Subscription,
            'publicationFee' => $journal->payments_enabled && $journal->publication_fee > 0,
            // Parts of an article that have a page of their own in the workflow.
            'citations' => $journal->citations !== MetadataRequirement::Off,
            // Whether references have more than their text, see `citationLookup`.
            'structuredCitations' => $journal->citations_metadata_lookup,
            // Whether references are looked up in other services.
            'citationLookup' => LookUpReferences::isPossibleIn($journal),
            'dataCitations' => $journal->data_citations !== MetadataRequirement::Off,
            'dataAvailability' => $journal->data_availability !== MetadataRequirement::Off,
            'funders' => $journal->funders !== MetadataRequirement::Off,
            'fundingStatement' => $journal->funding_statement !== MetadataRequirement::Off,
            // Public identifiers of articles or their galleys beside the DOI.
            'identifiers' => app(PublicIdentifiers::class)->for(IdentifiedKind::Publication, $journal) !== []
                || app(PublicIdentifiers::class)->for(IdentifiedKind::Galley, $journal) !== [],
            'reviewerSuggestions' => $journal->reviewer_suggestion_enabled,
            'orcid' => OrcidSettings::active($journal) !== null,
            // Whether those who upload files are told how to take their names out of them.
            'anonymityGuidelines' => $journal->show_ensuring_link,
            // Institutions subscribe, and have their own usage statistics.
            'institutions' => $usesPayments || $journal->hasInstitutionStatistics(),
        ];
    }

    /**
     * @param  list<string>  $codes
     * @return list<array{code: string, name: string, isRightToLeft: bool}>
     */
    private function languages(array $codes): array
    {
        return array_map(fn (string $code) => [
            'code' => $code,
            'name' => Languages::name($code),
            'isRightToLeft' => Languages::isRightToLeft($code),
        ], $codes);
    }

    /** Journals to switch to: all for site administrators, else those where the user has a role. */
    private function journals()
    {
        return Journal::query()
            ->unless($this->resource->isSiteAdmin(), fn ($query) => $query->whereIn('journal_id', $this->resource
                ->memberships()->active()
                ->join('user_groups', 'user_groups.user_group_id', '=', 'user_user_groups.user_group_id')
                ->select('user_groups.context_id')))
            ->orderBy('seq')
            ->orderBy('journal_id')
            ->get();
    }
}
