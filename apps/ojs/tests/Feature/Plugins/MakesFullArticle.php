<?php

namespace Tests\Feature\Plugins;

use Pkp\Core\Enums\CitationType;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\DataIdentifierType;
use Pkp\Core\Enums\DataRelationship;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\CreditRole;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Galleys\Galley;

/** For tests of what is sent to others: an article that has everything they can be told. */
trait MakesFullArticle
{
    protected function fullArticle(): Submission
    {
        $this->journal->forceFill([
            'enable_dois' => true, 'doi_prefix' => '10.1234', 'enabled_doi_types' => ['publication', 'representation', 'issue', 'peerReview'],
            'publisher_institution' => 'Press & Co', 'online_issn' => '2049-3630', 'print_issn' => '0378-5955',
            'abbreviation' => ['en' => 'Phys. T.'], 'acronym' => ['en' => 'PT'], 'contact_email' => 'office@example.org',
        ])->save();

        $issue = $this->issue(['date_published' => '2025-03-01', 'doi_id' => $this->doi('issue')->id]);
        $article = $this->article([
            'title' => ['en' => 'Salt &amp; <i>Water</i>', 'fr_CA' => 'Sel et eau'], 'subtitle' => ['en' => 'A Study'], 'prefix' => ['en' => 'The'],
            'abstract' => ['en' => '<p>First.</p><p>Second <b>bold</b>.</p>', 'fr_CA' => '<p>Premier.</p>'],
            'keywords' => ['en' => ['Salt', 'Water']], 'subjects' => ['en' => ['Chemistry']],
            'issue_id' => $issue->id, 'pages' => '12-19', 'article_number' => 'e7', 'date_published' => '2025-03-04',
            'license_url' => 'https://creativecommons.org/licenses/by/4.0/', 'copyright_holder' => ['en' => 'The Authors'], 'copyright_year' => 2025,
            'version_stage' => VersionStage::VersionOfRecord, 'version_major' => 1, 'version_minor' => 0,
            'doi_id' => $this->doi('article')->id,
        ]);

        $jane = Contributor::factory()->for($article)->create([
            'given_name' => ['en' => 'Jane', 'fr_CA' => 'Jeanne'], 'family_name' => ['en' => 'Doe', 'fr_CA' => 'Biche'],
            'orcid' => 'https://orcid.org/0000-0002-1825-0097', 'is_orcid_verified' => true, 'competing_interests' => ['en' => '<p>Owns a salt mine.</p>'],
        ]);
        $jane->roles()->attach(ContributorRole::factory()->for($this->journal)->create(['contributor_role_identifier' => ContributorRoleType::Author]));
        $jane->creditRoles()->attach(CreditRole::firstOrCreate(['credit_role_identifier' => 'https://credit.niso.org/contributor-roles/software/']));
        Affiliation::factory()->for($jane)->create(['name' => ['en' => 'Salt University']]);
        Contributor::factory()->for($article)->create(['given_name' => ['en' => 'Plato'], 'family_name' => null]);
        Contributor::factory()->for($article)->organization()->create(['organization_name' => ['en' => 'Sea Group']]);

        Funder::factory()->create([
            'submission_id' => $article->submission_id, 'name' => ['en' => 'Science Fund'],
            'grants' => [['grantNumber' => 'A-1', 'grantName' => 'Salt', 'grantDoi' => null], ['grantNumber' => 'A-2', 'grantName' => null, 'grantDoi' => '10.5555/grant']],
        ]);
        Citation::factory()->for($article)->create([
            'raw_citation' => 'Bohr, N. (1913). <i>On atoms</i>.', 'type' => CitationType::JournalArticle, 'title' => 'On atoms', 'source_name' => 'Philosophical Magazine',
            'source_type' => 'journal', 'source_issn' => '1941-5982', 'authors' => [['givenName' => 'Niels', 'familyName' => 'Bohr']], 'publication_date' => '1913-07-01', 'volume' => '26', 'first_page' => '1',
        ]);
        Citation::factory()->for($article)->create(['raw_citation' => 'Curie, M. https://doi.org/10.5555/radium', 'doi' => '10.5555/radium']);
        DataCitation::factory()->for($article)->create([
            'title' => 'Salt data', 'identifier' => '10.5555/data', 'identifier_type' => DataIdentifierType::Doi, 'relationship_type' => DataRelationship::Generated,
        ]);

        Galley::factory()->for($article)->create(['label' => 'PDF', 'doi_id' => $this->doi('pdf')->id]);
        $data = Galley::factory()->for($article)->create(['label' => 'Data', 'doi_id' => $this->doi('data')->id]);
        SubmissionFile::findOrFail($data->submission_file_id)->update(['name' => ['en' => 'measurements.csv']]);
        Genre::query()->whereKey(SubmissionFile::findOrFail($data->submission_file_id)->genre_id)->update(['supplementary' => 1]);

        return $article->submission()->firstOrFail();
    }

    protected function doi(string $suffix, DoiStatus $status = DoiStatus::Unregistered): Doi
    {
        return Doi::factory()->for($this->journal)->create(['doi' => "10.1234/$suffix", 'status' => $status]);
    }
}
