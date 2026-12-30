<?php

namespace App\Jats;

use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Localization\CountryNames;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Xml\XmlBuilder;

/** Who wrote an article, where they work, and what they say about competing interests. */
final readonly class People
{
    private HtmlContent $content;

    public function __construct(private XmlBuilder $xml, private WorkMetadata $metadata, private bool $withEmail)
    {
        $this->content = new HtmlContent($xml);
    }

    public function write(): void
    {
        $article = $this->metadata->work;

        if ($article->contributors->isEmpty()) {
            return;
        }

        // Colleagues share one.
        $organizations = $article->contributors->flatMap->affiliations->unique($this->nameOf(...))->filter(fn (Affiliation $affiliation) => $this->nameOf($affiliation) !== '')->values();
        $places = $organizations->mapWithKeys(fn (Affiliation $affiliation, int $index) => [$this->nameOf($affiliation) => 'aff-'.($index + 1)])->all();
        $interests = $article->contributors
            ->reject(fn (Contributor $contributor) => $contributor->contributor_type === ContributorType::Anonymous || HtmlContent::isEmpty($contributor->competing_interests->best($this->metadata->locale)))
            ->values()->mapWithKeys(fn (Contributor $contributor, int $index) => [$contributor->id => 'con-'.($index + 1)])->all();
        $contact = $article->contributors->find($article->primary_contact_id);
        $email = $this->withEmail && $contact?->contributor_type !== ContributorType::Anonymous ? $contact?->email : null;

        $this->xml->group('contrib-group', ['content-type' => 'author'], fn () => $article->contributors
            ->each(fn (Contributor $contributor) => $this->contributor($contributor, $places, $interests[$contributor->id] ?? null, $contributor === $contact, filled($email))));

        foreach ($organizations as $affiliation) {
            $this->xml->group('aff', ['id' => $places[$this->nameOf($affiliation)]], fn () => Front::institution($this->xml, $affiliation, $this->metadata->locale));
        }

        if (filled($email) || $interests !== []) {
            $this->xml->group('author-notes', [], function () use ($article, $email, $interests) {
                if (filled($email)) {
                    $this->xml->group('corresp', ['id' => 'corresp-1'], fn () => $this->xml->leaf('email', $email));
                }

                foreach ($interests as $id => $note) {
                    $this->content->group('fn', $article->contributors->find($id)->competing_interests->best($this->metadata->locale), ['fn-type' => 'coi-statement', 'id' => $note], hasOnlyParagraphs: true);
                }
            });
        }
    }

    /** @param array<string, string> $places the ids in the document, by the name of the organisation */
    private function contributor(Contributor $contributor, array $places, ?string $interests, bool $isContact, bool $hasEmail): void
    {
        $this->xml->group('contrib', ['contrib-type' => $this->kindOf($contributor), 'corresp' => $isContact ? 'yes' : null], function () use ($contributor, $places, $interests, $isContact, $hasEmail) {
            if ($contributor->contributor_type === ContributorType::Anonymous) {
                $this->xml->group('anonymous');
                $this->roles($contributor);

                return;
            }

            $this->name($contributor);

            foreach ($contributor->biography->all() as $locale => $biography) {
                $this->content->group('bio', $biography, ['xml:lang' => Languages::toBcp47($locale)]);
            }

            if (filled($contributor->country)) {
                $name = CountryNames::in($this->metadata->locale)[$contributor->country] ?? $contributor->country;
                $this->xml->group('address', [], fn () => $this->xml->leaf('country', $name, ['country' => $contributor->country]));
            }

            $this->roles($contributor);
            $this->xml->leaf('uri', $contributor->url);

            foreach ($contributor->affiliations->map($this->nameOf(...))->filter()->unique() as $name) {
                $this->xml->group('xref', ['ref-type' => 'aff', 'rid' => $places[$name]]);
            }

            if ($isContact && $hasEmail) {
                $this->xml->group('xref', ['ref-type' => 'corresp', 'rid' => 'corresp-1']);
            }

            if ($interests !== null) {
                $this->xml->group('xref', ['ref-type' => 'author-notes', 'rid' => $interests]);
            }
        });
    }

    private function name(Contributor $contributor): void
    {
        if ($contributor->contributor_type === ContributorType::Organization) {
            $this->xml->leaf('collab', $contributor->organization_name->best($this->metadata->locale));

            return;
        }

        self::person($this->xml, $contributor, $contributor->name($this->metadata->locale), $this->metadata->locale);
    }

    /** An account has the same names and the same iD as a contributor. */
    public static function person(XmlBuilder $xml, User|Contributor $person, string $shown, string $locale): void
    {
        // Given and family name have to come from the same language.
        $own = $person->given_name->bestLocale($locale);
        $given = trim((string) ($own === null ? '' : $person->given_name->in($own)));
        $family = trim((string) ($own === null ? '' : $person->family_name->in($own)));

        $xml->leaf('contrib-id', $person->orcid, ['contrib-id-type' => 'orcid', 'authenticated' => $person->hasVerifiedOrcid() ? 'true' : 'false']);

        if ("$given$family" === '') {
            trim($shown) === '' ? $xml->group('anonymous') : $xml->leaf('string-name', $shown);

            return;
        }

        $xml->group('name-alternatives', [], function () use ($xml, $person, $given, $family, $own) {
            $xml->leaf('string-name', $person->preferred_public_name->in($own), ['specific-use' => 'display'])
                ->group('name', ['name-style' => $family === '' ? 'given-only' : 'western', 'specific-use' => 'primary'], fn () => $xml
                    ->leaf('surname', $family)->leaf('given-names', $given));
        });
    }

    private function roles(Contributor $contributor): void
    {
        foreach ($contributor->creditRoles as $role) {
            $this->xml->leaf('role', $role->name($this->metadata->locale), [
                'vocab' => 'credit', 'vocab-identifier' => 'https://credit.niso.org/', 'vocab-term' => $role->name('en'),
                'vocab-term-identifier' => $role->credit_role_identifier,
                'degree-contribution' => $role->credit->credit_degree === null ? null : strtolower($role->credit->credit_degree->value),
            ]);
        }
    }

    private function kindOf(Contributor $contributor): string
    {
        $types = $contributor->roles->pluck('contributor_role_identifier');

        return strtolower(match (true) {
            $types->isEmpty(), $types->contains(ContributorRoleType::Author) => 'author',
            $types->contains(ContributorRoleType::Translator) => 'translator',
            default => $types->first()->value,
        });
    }

    private function nameOf(Affiliation $affiliation): string
    {
        return WorkMetadata::plain($affiliation->displayName($this->metadata->locale));
    }
}
