<?php

namespace NativeXml\Import;

use Illuminate\Support\Collection;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\Publication;
use Pkp\Core\Rules\CountryCode;
use Pkp\Core\Rules\Orcid;
use Pkp\Core\Rules\RorId;

/** Takes the contributors of a version out of the file. */
final readonly class Contributors
{
    /** @param Element $element `publication` */
    public function take(Element $element, Publication $publication, Session $session): void
    {
        $session->contributors = [];
        $contact = null;

        foreach ($element->allIn('authors', 'author') as $position => $author) {
            $contributor = $this->create($author, $position, $publication, $session);
            $session->contributors[$author->attribute('id') ?? "none-$position"] = $contributor;

            if (Session::isTrue($author->attribute('primary_contact'))) {
                $contact ??= $contributor;
            }
        }

        $contact = $session->contributors[$element->attribute('primary_contact_id') ?? ''] ?? $contact;

        if ($contact !== null) {
            $publication->update(['primary_contact_id' => $contact->id]);
        }
    }

    private function create(Element $author, int $position, Publication $publication, Session $session): Contributor
    {
        $locale = $publication->submission->locale;
        $type = ContributorType::tryFrom($author->attribute('contributor_type') ?? '') ?? ContributorType::Person;
        $names = $author->localized('givenname', $locale);

        $contributor = $publication->contributors()->create([
            'contributor_type' => $type,
            'seq' => Session::seq($author->attribute('seq'), $position + 1),
            'include_in_browse' => Session::isTrue($author->attribute('include_in_browse')),
            ...match ($type) {
                ContributorType::Person => $this->nameOfPerson($author, $names, $locale, $session),
                ContributorType::Organization => ['organization_name' => $names],
                ContributorType::Anonymous => [],
            },
            'email' => $session->valid($author->text('email'), ['email', 'max:90']),
            'country' => $session->valid($author->text('country'), [new CountryCode]),
            'url' => $session->valid($author->text('url'), ['url:http,https']),
            'biography' => $author->localized('biography', $locale),
            // ORCID confirmed it to another installation, so here it counts as not confirmed.
            'orcid' => $type === ContributorType::Person ? $session->valid(Orcid::normalize($author->text('orcid')), [new Orcid]) : null,
        ]);

        $session->pluginFields->take($author, $contributor, $session);
        $this->reportWhatIsMissing($author, $contributor, $session);
        $this->takeAffiliations($author, $contributor, $locale, $session);
        $contributor->roles()->attach($this->rolesOf($author, $contributor, $session)->pluck('contributor_role_id'));

        return $contributor;
    }

    /**
     * @param  array<string, string>  $given
     * @return array<string, array<string, string>>
     */
    private function nameOfPerson(Element $author, array $given, string $locale, Session $session): array
    {
        $family = $author->localized('familyname', $locale);

        if ($given === []) {
            // Without a given name there is no name at all. One name is enough, but it has to be the given one.
            [$given, $family] = [$family, []];
            $given === [] && $session->error('plugins.importexport.native.import.error.nameMissing', ['line' => $author->line]);
        } elseif (! isset($given[$locale])) {
            // Every contributor has a name in the language of the submission. Both parts from the same language.
            $other = array_key_first($given);
            $given[$locale] = $given[$other];
            $family = array_filter([...$family, $locale => $family[$other] ?? null], filled(...));
        }

        return ['given_name' => $given, 'family_name' => $family];
    }

    /** What the form asks for, and the publication does not have. A value that is there but not valid is reported already. */
    private function reportWhatIsMissing(Element $author, Contributor $contributor, Session $session): void
    {
        $missing = match ($contributor->contributor_type) {
            ContributorType::Person => ['email' => 'plugins.importexport.common.error.missingEmail', 'country' => 'plugins.importexport.common.error.missingCountry'],
            ContributorType::Organization => ['country' => 'plugins.importexport.common.error.missingCountry'],
            ContributorType::Anonymous => [],
        };

        // Who has no name either is an error already.
        foreach ($contributor->name() === '' ? [] : $missing as $element => $message) {
            if ($author->text($element) === null) {
                $session->warning($message, ['authorName' => $contributor->name()]);
            }
        }
    }

    private function takeAffiliations(Element $author, Contributor $contributor, string $locale, Session $session): void
    {
        foreach ($author->children as $element) {
            $names = $element->localized('name', $locale);

            if ($element->name === 'rorAffiliation' && ($ror = $session->valid($element->text('ror'), [new RorId])) !== null) {
                $contributor->affiliations()->create(['ror' => $ror, 'name' => $names]);
            } elseif (in_array($element->name, ['affiliation', 'rorAffiliation'], true) && $names !== []) {
                $contributor->affiliations()->create(['name' => $names]);
            }
        }

        // Up to 3.4 there was one, as a text in each language.
        $texts = $author->localized('affiliation', $locale);

        if ($texts !== []) {
            $contributor->affiliations()->create(['name' => $texts]);
        }
    }

    /**
     * Up to 3.5 the file has the name of a user group instead.
     *
     * @return Collection<int, ContributorRole>
     */
    private function rolesOf(Element $author, Contributor $contributor, Session $session): Collection
    {
        $numbers = $author->allIn('contributor_roles', 'contributor_role_id');
        $group = $author->attribute('user_group_ref');
        $roles = $group === null
            ? collect($numbers)->map(fn (Element $number) => $this->roleOf((int) $number->value(), $session))->filter()->unique('contributor_role_id')
            : $session->contributorRoles()->filter(fn (ContributorRole $role) => in_array(mb_strtolower($group), array_map(mb_strtolower(...), $role->name->all()), true));

        if ($roles->isNotEmpty()) {
            return $roles;
        }

        if ($numbers !== []) {
            $session->warning('plugins.importexport.native.import.warning.unknownContributorRole', ['name' => $contributor->name()]);
        }

        return $session->contributorRoles()->where('contributor_role_identifier', ContributorRoleType::Author)->take(1);
    }

    /**
     * The numbers are of the context that the file is from. Its note says what
     * they mean there. Without it they can only be right in the same context.
     */
    private function roleOf(int $number, Session $session): ?ContributorRole
    {
        $roles = $session->contributorRoles();
        $same = $roles->firstWhere('contributor_role_id', $number);
        $meaning = $session->meaningOfRole($number);

        return $meaning === null || $same?->contributor_role_identifier === $meaning
            ? $same
            : $roles->firstWhere('contributor_role_identifier', $meaning);
    }
}
