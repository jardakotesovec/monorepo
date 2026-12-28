import {useUrl} from '@/composables/useUrl';
import {t} from '@/utils/i18n';
import {loadData} from '@/utils/loadData.js';
import {getRelationshipLabels, identifierLabels} from './dataCitationLabels.js';

/** The form to add a dataset to a version, or to edit the given one */
export async function buildDataCitationForm(
	{
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldSelect,
		addField,
		setValues,
	},
	path,
	dataCitation,
) {
	const {relationshipTypes, identifierTypes} = await loadData(
		'dataCitationOptions',
	);
	const relationshipLabels = getRelationshipLabels();
	const large = {size: 'large', value: ''};

	initEmptyForm('dataCitation', {
		action: useUrl(dataCitation ? `${path}/${dataCitation.id}` : path).apiUrl
			.value,
		method: dataCitation ? 'PATCH' : 'POST',
		spacingVariant: 'fullWidth',
		toRequest: ({authors, year, ...values}) => ({
			...values,
			year: year || null,
			authors: authors.filter(({givenName, familyName, orcid}) =>
				[givenName, familyName, orcid].some(Boolean),
			),
		}),
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldText('title', {
		label: t('submission.dataCitations.label.title'),
		isRequired: true,
		...large,
	});
	addFieldSelect('relationshipType', {
		label: t('submission.dataCitations.label.relationshipType'),
		options: [
			{value: '', label: ''},
			...relationshipTypes.map((type) => ({
				value: type,
				label: relationshipLabels[type],
			})),
		],
		isRequired: true,
		size: 'large',
		value: '',
	});
	addFieldSelect('identifierType', {
		label: t('submission.dataCitations.label.identifierType'),
		options: [
			{value: null, label: ''},
			...identifierTypes.map((type) => ({
				value: type,
				label: identifierLabels[type],
			})),
		],
		value: null,
	});
	addFieldText('identifier', {
		label: t('submission.dataCitations.label.identifier'),
		...large,
	});
	addFieldText('repository', {
		label: t('submission.dataCitations.label.repository'),
		...large,
	});
	addFieldText('url', {
		label: t('submission.dataCitations.label.url'),
		...large,
	});
	addFieldText('year', {
		label: t('submission.dataCitations.label.year'),
		size: 'small',
		value: '',
	});
	addField('authors', {
		component: 'field-authors',
		label: t('submission.dataCitations.label.creators'),
		value: [],
	});

	if (dataCitation) {
		setValues(dataCitation);
	}
}
