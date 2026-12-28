import {t} from '@/utils/i18n';
import {useUrl} from '@/composables/useUrl';

/** What can have a DOI */
export function getDoiTypes() {
	return [
		{value: 'publication', label: t('article.articles')},
		{value: 'issue', label: t('issue.issues')},
		{
			value: 'representation',
			label: t('doi.manager.settings.galleysWithDescription'),
		},
		{value: 'peerReview', label: t('submission.peerReview')},
	];
}

export function addDoiSetupFields(
	{addGroup, addFieldOptions, addFieldText, addFieldSelect, addFieldHtml},
	settings,
) {
	const {pageUrl: doiManagementUrl} = useUrl('dois');
	const agency = settings.registrationAgencies.find(
		({name}) => name === settings.registrationAgency,
	);
	/** An agency registers only some types. */
	const isAvailable = (type) => !agency || agency.types.includes(type);

	addGroup('default');
	addFieldOptions('enableDois', 'checkbox', {
		label: t('manager.setup.dois'),
		options: [{value: true, label: t('manager.setup.enableDois.description')}],
	});

	const doiSettings = {groupId: 'doiSettings'};
	addGroup('doiSettings', {showWhen: 'enableDois'});
	addFieldOptions('enabledDoiTypes', 'checkbox', {
		...doiSettings,
		label: t('doi.manager.settings.doiObjects'),
		description: t('doi.manager.settings.doiObjectsRequired'),
		options: getDoiTypes().filter(({value}) => isAvailable(value)),
	});
	addFieldText('doiPrefix', {
		...doiSettings,
		label: t('doi.manager.settings.doiPrefix'),
		description: t('doi.manager.settings.doiPrefix.description'),
		size: 'small',
	});
	addFieldSelect('doiCreationTime', {
		...doiSettings,
		label: t('doi.manager.settings.doiCreationTime.label'),
		description: t('doi.manager.settings.doiCreationTime.description'),
		options: [
			{
				value: 'immediateCreationTime',
				label: t('doi.manager.settings.doiCreationTime.immediate'),
			},
			{
				value: 'copyEditCreationTime',
				label: t('doi.manager.settings.doiCreationTime.copyedit'),
			},
			{
				value: 'publicationCreationTime',
				label: t('doi.manager.settings.doiCreationTime.publication'),
			},
			{
				value: 'neverCreationTime',
				label: t('doi.manager.settings.doiCreationTime.never'),
			},
		],
	});
	addFieldOptions('doiSuffixType', 'radio', {
		...doiSettings,
		label: t('doi.manager.settings.doiSuffix'),
		description: t('doi.manager.settings.doiSuffix.description'),
		options: [
			{value: 'default', label: t('doi.manager.settings.doiSuffixDefault')},
			{
				value: 'customId',
				label: t('doi.manager.settings.doiSuffixManual', {
					doiManagementUrl: doiManagementUrl.value,
				}),
			},
			{
				value: 'customPattern',
				label: t('doi.manager.settings.doiSuffixUserDefined'),
			},
		],
	});
	addFieldOptions('doiVersioning', 'radio', {
		...doiSettings,
		label: t('doi.manager.settings.doiVersioning'),
		description: t('doi.manager.settings.doiVersioning.description'),
		options: [
			{value: true, label: t('doi.manager.settings.doiVersioning.yes')},
			{value: false, label: t('doi.manager.settings.doiVersioning.no')},
		],
	});

	const doiPattern = {groupId: 'doiPattern'};
	addGroup('doiPattern', {
		label: t('doi.manager.settings.doiSuffix.custom'),
		description: t('doi.manager.settings.doiSuffixPattern'),
		showWhen: ['doiSuffixType', 'customPattern'],
	});
	addFieldText('doiPublicationSuffixPattern', {
		...doiPattern,
		label: t('manager.language.submissions'),
	});
	addFieldText('doiRepresentationSuffixPattern', {
		...doiPattern,
		label: t('doi.manager.settings.enableRepresentationDoi'),
	});
	addFieldText('doiIssueSuffixPattern', {
		...doiPattern,
		label: t('issue.issues'),
	});
	addFieldHtml('peerReviewSuffix', {
		...doiPattern,
		label: t('submission.peerReview'),
		description: t('doi.manager.settings.doiSuffixUserDefine.notSupported'),
		isInert: true,
	});

	return {enabledDoiTypes: settings.enabledDoiTypes.filter(isAvailable)};
}

export function addDoiRegistrationFields(
	{addFieldSelect, addFieldOptions, addFieldHtml},
	{registrationAgencies},
) {
	if (!registrationAgencies.length) {
		addFieldHtml('noPluginsEnabled', {
			label: t(
				'doi.manager.settings.registrationAgency.noPluginsEnabled.label',
			),
			description: t(
				'doi.manager.settings.registrationAgency.noPluginsEnabled.description',
			),
			isInert: true,
		});
		return;
	}

	addFieldSelect('registrationAgency', {
		label: t('doi.manager.settings.registrationAgency'),
		description: t('doi.manager.settings.registrationAgency.description'),
		options: [
			{value: null, label: t('doi.manager.settings.registrationAgency.none')},
			...registrationAgencies.map(({name, title}) => ({
				value: name,
				label: title,
			})),
		],
	});
	addFieldOptions('automaticDoiDeposit', 'checkbox', {
		label: t('doi.manager.setup.automaticDeposit'),
		description: t('doi.manager.setup.automaticDeposit.description'),
		options: [
			{value: true, label: t('doi.manager.setup.automaticDeposit.enable')},
		],
		showWhen: 'registrationAgency',
	});
}
