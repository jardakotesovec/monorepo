import {t} from '@/utils/i18n';
import {useUrl} from '@/composables/useUrl';
import {TEXT_EDITOR} from '@/components/Form/editors';
import {getCreativeCommonsLicenses} from '@/utils/licenses';

export function addLicenseFields({
	addFieldOptions,
	addField,
	addFieldText,
	addFieldRichTextArea,
}) {
	addFieldOptions('copyrightHolderType', 'radio', {
		label: t('submission.copyrightHolder'),
		options: [
			{value: 'author', label: t('user.role.author')},
			{value: 'context', label: t('context.context')},
			{value: 'other', label: t('submission.copyrightHolder.other')},
		],
	});
	addFieldText('copyrightHolderOther', {
		label: t('submission.copyrightOther'),
		description: t('submission.copyrightOther.description'),
		isMultilingual: true,
		isRequired: ['copyrightHolderType', ['other']],
		showWhen: ['copyrightHolderType', 'other'],
	});
	addField('licenseUrl', {
		component: 'field-radio-input',
		label: t('manager.distribution.license'),
		options: [
			...getCreativeCommonsLicenses(),
			{
				value: 'other',
				label: t('manager.distribution.license.other'),
				isInput: true,
			},
		],
	});
	addFieldRichTextArea('licenseTerms', {
		...TEXT_EDITOR,
		label: t('manager.distribution.licenseTerms'),
		tooltip: t('manager.distribution.licenseTerms.description'),
		isMultilingual: true,
	});
}

export function addSearchIndexingFields({
	addGroup,
	addFieldText,
	addFieldTextArea,
}) {
	const {pageUrl} = useUrl('sitemap');

	addGroup('search', {
		label: t('manager.setup.searchEngineIndexing'),
		description: t('manager.setup.searchEngineIndexing.description', {
			sitemapUrl: pageUrl.value,
		}),
	});
	addFieldText('searchDescription', {
		groupId: 'search',
		label: t('common.description'),
		tooltip: t('manager.setup.searchDescription.description'),
		isMultilingual: true,
	});
	addFieldTextArea('customHeaders', {
		groupId: 'search',
		label: t('manager.distribution.customHeaders'),
		tooltip: t('manager.distribution.customHeaders.description'),
		isMultilingual: true,
	});
}

export function addPaymentFields(
	{addGroup, addFieldOptions, addFieldSelect},
	{currencies},
) {
	addGroup('setup', {label: t('navigation.setup')});
	addFieldOptions('paymentsEnabled', 'checkbox', {
		groupId: 'setup',
		label: t('common.enable'),
		options: [
			{value: true, label: t('manager.payment.options.enablePayments')},
		],
	});
	addFieldSelect('currency', {
		groupId: 'setup',
		label: t('manager.paymentMethod.currency'),
		options: currencies.map(({code, name}) => ({value: code, label: name})),
		isRequired: true,
		showWhen: 'paymentsEnabled',
	});
}

/** For an application that has methods of payment */
export function addPaymentMethodFields(
	{addGroup, addFieldSelect, addFieldTextArea},
	{paymentMethods},
) {
	addFieldSelect('paymentPluginName', {
		groupId: 'setup',
		label: t('plugins.categories.paymethod'),
		options: paymentMethods.map(({name, title}) => ({
			value: name,
			label: title,
		})),
		showWhen: 'paymentsEnabled',
	});

	addGroup('manualPayment', {showWhen: ['paymentPluginName', 'ManualPayment']});
	addFieldTextArea('manualPaymentInstructions', {
		groupId: 'manualPayment',
		label: t('payment.manual.instructions'),
		description: t('payment.manual.instructions.description'),
	});
}

export function addStatisticsFields(
	{addFieldOptions},
	{availableGeoLevels, hasInstitutionStatistics, hasPublicSushiApi},
) {
	if (availableGeoLevels.length > 1) {
		addFieldOptions('enableGeoUsageStats', 'radio', {
			label: t('manager.settings.statistics.geoUsageStats'),
			description: t('manager.settings.statistics.geoUsageStats.description'),
			options: [
				{
					value: 'disabled',
					label: t('manager.settings.statistics.geoUsageStats.disabled'),
				},
				{
					value: 'country',
					label: t('manager.settings.statistics.geoUsageStats.countryLevel'),
				},
				{
					value: 'country+region',
					label: t('manager.settings.statistics.geoUsageStats.regionLevel'),
				},
				{
					value: 'country+region+city',
					label: t('manager.settings.statistics.geoUsageStats.cityLevel'),
				},
			].filter(({value}) => availableGeoLevels.includes(value)),
		});
	}
	if (hasInstitutionStatistics) {
		addFieldOptions('enableInstitutionUsageStats', 'checkbox', {
			label: t('manager.settings.statistics.institutionUsageStats'),
			description: t(
				'manager.settings.statistics.institutionUsageStats.description',
			),
			options: [
				{
					value: true,
					label: t('manager.settings.statistics.institutionUsageStats.enable'),
				},
			],
		});
	}
	if (hasPublicSushiApi) {
		addFieldOptions('isSushiApiPublic', 'checkbox', {
			label: t('manager.settings.statistics.publicSushiApi'),
			description: t('manager.settings.statistics.publicSushiApi.description'),
			options: [
				{
					value: true,
					label: t('manager.settings.statistics.publicSushiApi.public'),
				},
			],
		});
	}
}
