import {escapeHtml} from '@/utils/html';
import {t} from '@/utils/i18n';

export function addSiteAccessFields({addFieldOptions}) {
	addFieldOptions('restrictSiteAccess', 'checkbox', {
		label: t('manager.setup.siteAccess.view'),
		options: [{value: true, label: t('manager.setup.restrictSiteAccess')}],
	});
	addFieldOptions('restrictArticleAccess', 'checkbox', {
		label: t('manager.setup.siteAccess.viewContent'),
		options: [{value: true, label: t('manager.setup.restrictArticleAccess')}],
	});
	addFieldOptions('disableUserReg', 'radio', {
		label: t('manager.setup.userRegistration'),
		options: [
			{value: false, label: t('manager.setup.enableUserRegistration')},
			{value: true, label: t('manager.setup.disableUserRegistration')},
		],
	});
}

export function addOrcidFields(
	{addGroup, addFieldOptions, addFieldHtml, addFieldSelect, addFieldText},
	{
		isManagedBySite,
		siteOrcidApiType,
		siteOrcidClientId,
		hasOrcidClientSecret,
		orcidApiType,
	},
) {
	addGroup('enable');
	addGroup('api', {
		...(!isManagedBySite && {showWhen: 'orcidEnabled'}),
	});

	addFieldOptions('orcidEnabled', 'checkbox', {
		groupId: 'enable',
		label: t('orcid.fieldset'),
		options: [
			{
				value: true,
				label: t('orcid.manager.context.enabled'),
				disabled: isManagedBySite,
			},
		],
		// What is saved for the journal must not follow the site.
		isInert: isManagedBySite,
	});
	addFieldHtml('orcidDescription', {
		groupId: 'enable',
		label: t('orcid.manager.settings.title'),
		description: isManagedBySite
			? t('orcid.manager.settings.description.globallyconfigured')
			: t('orcid.manager.settings.description'),
		isInert: true,
	});

	if (isManagedBySite) {
		addFieldHtml('siteOrcidApiType', {
			groupId: 'api',
			label: t('orcid.manager.settings.orcidProfileAPIPath'),
			description: getApiTypes().find(({value}) => value === siteOrcidApiType)
				?.label,
			isInert: true,
		});
		addFieldHtml('siteOrcidClientId', {
			groupId: 'api',
			label: t('orcid.manager.settings.orcidClientId'),
			description: escapeHtml(siteOrcidClientId ?? ''),
			isInert: true,
		});
	} else {
		addOrcidApiFields({addFieldSelect, addFieldText}, {hasOrcidClientSecret});
	}
	addFieldText('orcidCity', {
		groupId: 'api',
		label: t('orcid.manager.settings.city'),
	});
	addFieldOptions('orcidSendMailToAuthorsOnPublication', 'checkbox', {
		groupId: 'api',
		label: t('orcid.manager.settings.mailSectionTitle'),
		options: [
			{
				value: true,
				label: t('orcid.manager.settings.sendMailToAuthorsOnPublication'),
			},
		],
	});
	addFieldSelect('orcidLogLevel', {
		groupId: 'api',
		label: t('orcid.manager.settings.logSectionTitle'),
		description: t('orcid.manager.settings.logLevel.help'),
		options: [
			{value: 'ERROR', label: t('orcid.manager.settings.logLevel.error')},
			{value: 'INFO', label: t('orcid.manager.settings.logLevel.all')},
		],
	});

	return {
		orcidApiType: orcidApiType ?? 'publicProduction',
		...(isManagedBySite && {orcidEnabled: true}),
	};
}

function getApiTypes() {
	return [
		{
			value: 'publicProduction',
			label: t('orcid.manager.settings.orcidProfileAPIPath.public'),
		},
		{
			value: 'publicSandbox',
			label: t('orcid.manager.settings.orcidProfileAPIPath.publicSandbox'),
		},
		{
			value: 'memberProduction',
			label: t('orcid.manager.settings.orcidProfileAPIPath.member'),
		},
		{
			value: 'memberSandbox',
			label: t('orcid.manager.settings.orcidProfileAPIPath.memberSandbox'),
		},
	];
}

/** How to reach ORCID. The journal has it, or the site for all journals. */
export function addOrcidApiFields(
	{addFieldSelect, addFieldText},
	{hasOrcidClientSecret},
) {
	addFieldSelect('orcidApiType', {
		groupId: 'api',
		label: t('orcid.manager.settings.orcidProfileAPIPath'),
		isRequired: true,
		options: getApiTypes(),
	});
	addFieldText('orcidClientId', {
		groupId: 'api',
		label: t('orcid.manager.settings.orcidClientId'),
		isRequired: true,
	});
	addFieldText('orcidClientSecret', {
		groupId: 'api',
		label: t('orcid.manager.settings.orcidClientSecret'),
		description: hasOrcidClientSecret
			? t('userAccess.orcidSecretIsSet')
			: undefined,
		inputType: 'password',
		isRequired: !hasOrcidClientSecret,
		value: '',
	});
}

/** The secret is never given out by the API. Left empty it stays as it is. */
export function toOrcidRequest({orcidClientSecret, ...values}) {
	return {...values, ...(orcidClientSecret && {orcidClientSecret})};
}
