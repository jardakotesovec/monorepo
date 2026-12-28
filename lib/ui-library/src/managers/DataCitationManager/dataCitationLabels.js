import {t} from '@/utils/i18n';

export function getRelationshipLabels() {
	return {
		supporting: t('submission.dataCitations.label.relationshipType.supporting'),
		generated: t('submission.dataCitations.label.relationshipType.generated'),
		analyzed: t('submission.dataCitations.label.relationshipType.analyzed'),
		nonAnalyzed: t(
			'submission.dataCitations.label.relationshipType.non-analyzed',
		),
	};
}

/** The names of the registries, the same in all languages */
export const identifierLabels = {
	doi: 'DOI',
	accession: 'Accession',
	purl: 'PURL',
	ark: 'ARK',
	uri: 'URI',
	arxiv: 'arXiv',
	ecli: 'ECLI',
	handle: 'Handle',
	issn: 'ISSN',
	isbn: 'ISBN',
	pmid: 'PMID',
	pmcid: 'PMCID',
	uuid: 'UUID',
};
