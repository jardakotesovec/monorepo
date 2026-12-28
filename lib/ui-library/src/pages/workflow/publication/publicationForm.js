import {h} from 'vue';
import {t} from '@/utils/i18n';
import {hasField} from './publicationFields.js';
import {
	buildDataAvailabilityForm,
	buildFundingStatementForm,
	buildIssueForm,
	buildLicenseForm,
	buildMetadataForm,
	buildTitleAbstractForm,
} from './publicationForms.js';
import PublicationForm from './PublicationForm.vue';

/**
 * The boxes of the workflow page that are one form about the version. Plugins
 * change them with `extendForm('publicationMetadata', …)` and so on.
 */
function publicationForm(id, build, getEmptyText = () => '') {
	const component = (props) =>
		h(PublicationForm, {...props, id, build, emptyText: getEmptyText(props)});
	component.props = ['submission', 'publication'];
	return component;
}

export const PublicationTitleAbstract = publicationForm(
	'publicationTitleAbstract',
	buildTitleAbstractForm,
);
export const PublicationMetadata = publicationForm(
	'publicationMetadata',
	buildMetadataForm,
	({publication}) =>
		[
			'keywords',
			'subjects',
			'disciplines',
			'supportingAgencies',
			'coverage',
			'rights',
			'source',
			'type',
		].some((name) => hasField(publication, name)) ||
		publication.requirements.articleNumber ||
		publication.requirements.publisherId
			? ''
			: t('publication.metadata.none'),
);
export const PublicationDataAvailability = publicationForm(
	'publicationDataAvailability',
	buildDataAvailabilityForm,
);
export const PublicationFundingStatement = publicationForm(
	'publicationFundingStatement',
	buildFundingStatementForm,
);
export const PublicationLicense = publicationForm(
	'publicationLicense',
	buildLicenseForm,
);
export const PublicationIssue = publicationForm(
	'publicationIssue',
	buildIssueForm,
);
