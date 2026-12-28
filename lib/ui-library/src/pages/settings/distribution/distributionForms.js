import {t} from '@/utils/i18n';
import {useUrl} from '@/composables/useUrl';
import {TEXT_EDITOR} from '@/components/Form/editors';
import {getCreativeCommonsLicenses} from '@/utils/licenses';
import {getMonthsLabel} from '@/managers/SubscriptionTypeManager/subscriptionTypes.js';

const MAX_DELAY_IN_MONTHS = 60;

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
	addFieldOptions('copyrightYearBasis', 'radio', {
		label: t('submission.copyrightYear'),
		description: t('manager.distribution.copyrightYearBasis.description'),
		options: [
			{
				value: 'issue',
				label: t('manager.distribution.copyrightYearBasis.issue'),
			},
			{
				value: 'submission',
				label: t('manager.distribution.copyrightYearBasis.submission'),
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

export function addAccessFields({addFieldOptions, addFieldSelect}, settings) {
	addFieldOptions('publishingMode', 'radio', {
		label: t('manager.distribution.publishingMode'),
		options: [
			{
				value: 'openAccess',
				label: t('manager.distribution.publishingMode.openAccess'),
			},
			{
				value: 'subscription',
				label: t('manager.distribution.publishingMode.subscription'),
			},
			{value: 'none', label: t('manager.distribution.publishingMode.none')},
		],
	});
	addFieldSelect('delayedOpenAccessDuration', {
		label: t('about.delayedOpenAccess'),
		options: [
			{value: 0, label: t('common.disabled')},
			...Array.from({length: MAX_DELAY_IN_MONTHS}, (_, index) => ({
				value: index + 1,
				label: getMonthsLabel(index + 1),
			})),
		],
		showWhen: ['publishingMode', 'subscription'],
	});
	addFieldOptions('enableOai', 'radio', {
		label: t('manager.setup.enableOai'),
		description: t('manager.setup.enableOai.description'),
		options: [
			{value: true, label: t('common.enable')},
			{value: false, label: t('common.disable')},
		],
	});

	return {delayedOpenAccessDuration: settings.delayedOpenAccessDuration ?? 0};
}

export function addPaymentFields(
	{addGroup, addFieldOptions, addFieldSelect, addFieldTextArea},
	{currencies, paymentMethods},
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

export function addArchivingFields(
	{addFieldOptions, addFieldHtml},
	{isClosedToVisitors},
) {
	const {pageUrl: lockssUrl} = useUrl('gateway/lockss');
	const {pageUrl: clockssUrl} = useUrl('gateway/clockss');

	if (isClosedToVisitors) {
		addFieldHtml('isClosedToVisitors', {
			label: t('common.notice'),
			description: t('manager.setup.archiving.closedToVisitors'),
			isInert: true,
		});
	}
	addFieldOptions('enableLockss', 'checkbox', {
		label: t('manager.setup.lockssTitle'),
		options: [
			{
				value: true,
				label: t('manager.setup.lockssEnable', {lockssUrl: lockssUrl.value}),
			},
		],
	});
	addFieldOptions('enableClockss', 'checkbox', {
		label: t('manager.setup.clockssTitle'),
		options: [
			{
				value: true,
				label: t('manager.setup.clockssEnable', {clockssUrl: clockssUrl.value}),
			},
		],
	});
}
