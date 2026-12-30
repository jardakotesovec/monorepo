import {escapeHtml} from '@/utils/html';
import {localize, t} from '@/utils/i18n';
import {hasReviews} from '@/utils/stages';
import {addOrcidApiFields} from '../settings/access/accessForms.js';
import {FULL_EDITOR} from '@/components/Form/editors';

/**
 * @param {Object} form
 * @param {Object} site
 * @param {Array} contexts - All contexts. Readers can only be sent to one that is public.
 */
export function addSiteFields(
	{addFieldText, addFieldSelect, addFieldOptions},
	site,
	contexts,
) {
	const publicContexts = contexts.filter(({isEnabled}) => isEnabled);

	addFieldText('title', {
		label: t('admin.settings.siteTitle'),
		isMultilingual: true,
		isRequired: true,
	});
	if (publicContexts.length) {
		addFieldSelect('redirectContextId', {
			label: t('admin.settings.redirect'),
			description: t('admin.settings.redirectInstructions'),
			options: [
				{value: '', label: ''},
				...publicContexts.map(({id, name}) => ({
					value: id,
					label: localize(name),
				})),
			],
		});
	}
	if (hasReviews()) {
		addFieldOptions('disableSharedReviewerStatistics', 'checkbox', {
			label: t('admin.settings.sharedReviewerStatistics'),
			description: t('admin.settings.sharedReviewerStatistics.description'),
			options: [
				{
					value: true,
					label: t('admin.settings.sharedReviewerStatistics.disable'),
				},
			],
		});
	}

	return {redirectContextId: site.redirectContextId ?? ''};
}

export function toSiteRequest({redirectContextId, ...values}) {
	return {
		...values,
		...(redirectContextId !== undefined && {
			redirectContextId: redirectContextId || null,
		}),
	};
}

export function addSecurityFields({addGroup, addFieldText, addFieldOptions}) {
	const passwords = {groupId: 'passwords'};
	addGroup('passwords', {label: t('admin.settings.security.passwordPolicy')});
	addFieldText('minPasswordLength', {
		...passwords,
		label: t('admin.settings.minPasswordLength'),
		inputType: 'number',
		size: 'small',
		isRequired: true,
	});
	addFieldOptions('passwordUncompromisedEnabled', 'checkbox', {
		...passwords,
		label: t('admin.settings.security.passwordUncompromised'),
		description: t('admin.settings.security.passwordUncompromised.description'),
		options: [
			{
				value: true,
				label: t('admin.settings.security.passwordUncompromised.enable.label'),
			},
		],
	});

	const rateLimit = {groupId: 'rateLimit'};
	addGroup('rateLimit', {
		label: t('admin.settings.security.rateLimit'),
		description: t('admin.settings.security.rateLimit.description'),
	});
	addFieldOptions('rateLimitEnabled', 'checkbox', {
		...rateLimit,
		label: t('admin.settings.security.rateLimit.enable'),
		options: [
			{
				value: true,
				label: t('admin.settings.security.rateLimit.enable.label'),
			},
		],
	});
	addFieldText('rateLimitMaxAttempts', {
		...rateLimit,
		label: t('admin.settings.security.rateLimit.maxAttempts'),
		description: t('admin.settings.security.rateLimit.maxAttempts.description'),
		inputType: 'number',
		size: 'small',
		showWhen: 'rateLimitEnabled',
	});
	addFieldText('rateLimitDecaySeconds', {
		...rateLimit,
		label: t('admin.settings.security.rateLimit.decaySeconds'),
		description: t(
			'admin.settings.security.rateLimit.decaySeconds.description',
		),
		inputType: 'number',
		size: 'small',
		showWhen: 'rateLimitEnabled',
	});
}

export function addSiteInformationFields({addFieldText, addFieldRichTextArea}) {
	addFieldRichTextArea('about', {
		...FULL_EDITOR,
		label: t('admin.settings.about'),
	});
	addFieldText('contactName', {
		label: t('admin.settings.contactName'),
		isMultilingual: true,
		isRequired: true,
	});
	addFieldText('contactEmail', {
		label: t('admin.settings.contactEmail'),
		isMultilingual: true,
		isRequired: true,
	});
	addFieldRichTextArea('privacyStatement', {
		...FULL_EDITOR,
		label: t('manager.setup.privacyStatement'),
		description: t('manager.setup.privacyStatement.description'),
	});
}

/** @param {Array} contexts - All contexts */
export function addBulkEmailFields(
	{addFieldOptions},
	contexts,
	hostedContextsUrl,
) {
	addFieldOptions('enableBulkEmails', 'checkbox', {
		label: t('admin.settings.enableBulkEmails.label'),
		description: t('admin.settings.enableBulkEmails.description', {
			hostedContextsUrl,
		}),
		options: contexts.map(({id, name}) => ({
			value: id,
			label: escapeHtml(localize(name)),
		})),
	});
}

export function addSiteStatisticsFields({
	addGroup,
	addFieldOptions,
	addFieldText,
}) {
	const collection = {groupId: 'collection'};
	addGroup('collection', {
		label: t('admin.settings.statistics.collection'),
		description: t('admin.settings.statistics.collection.description'),
	});
	addFieldOptions('enableGeoUsageStats', 'radio', {
		...collection,
		label: t('manager.settings.statistics.geoUsageStats'),
		description: t('admin.settings.statistics.geo.description'),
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
		],
	});
	addFieldOptions('enableInstitutionUsageStats', 'checkbox', {
		...collection,
		label: t('manager.settings.statistics.institutionUsageStats'),
		description: t('admin.settings.statistics.institutions.description'),
		options: [
			{
				value: true,
				label: t('manager.settings.statistics.institutionUsageStats.enable'),
			},
		],
	});

	const storage = {groupId: 'storage'};
	addGroup('storage', {
		label: t('admin.settings.statistics.storage'),
		description: t('admin.settings.statistics.storage.description'),
	});
	addFieldOptions('keepDailyUsageStats', 'radio', {
		...storage,
		label: t('admin.settings.statistics.keepDaily'),
		description: t('admin.settings.statistics.keepDaily.description'),
		options: [
			{value: false, label: t('admin.settings.statistics.keepDaily.discard')},
			{value: true, label: t('admin.settings.statistics.keepDaily.keep')},
		],
	});
	addFieldOptions('compressStatsLogs', 'radio', {
		...storage,
		label: t('admin.settings.statistics.compressStatsLogs.label'),
		description: t('admin.settings.statistics.compressStatsLogs.description', {
			path: 'usageStats/archive',
		}),
		options: [
			{
				value: false,
				label: t('admin.settings.statistics.compressStatsLogs.default'),
			},
			{
				value: true,
				label: t('admin.settings.statistics.compressStatsLogs.compress'),
			},
		],
	});

	const sushi = {groupId: 'sushi'};
	addGroup('sushi', {
		label: t('admin.settings.statistics.sushi'),
		description: t('admin.settings.statistics.sushi.description'),
	});
	addFieldOptions('isSushiApiPublic', 'radio', {
		...sushi,
		label: t('manager.settings.statistics.publicSushiApi'),
		description: t('admin.settings.statistics.sushi.public.description'),
		options: [
			{
				value: true,
				label: t('manager.settings.statistics.publicSushiApi.public'),
			},
			{
				value: false,
				label: t('admin.settings.statistics.publicSushiApi.private'),
			},
		],
	});
	addFieldOptions('isSiteSushiPlatform', 'checkbox', {
		...sushi,
		label: t('admin.settings.statistics.sushiPlatform'),
		description: t('admin.settings.statistics.sushiPlatform.description'),
		options: [
			{
				value: true,
				label: t('admin.settings.statistics.sushiPlatform.isSiteSushiPlatform'),
			},
		],
	});
	addFieldText('sushiPlatformId', {
		...sushi,
		label: t('admin.settings.statistics.sushiPlatform.sushiPlatformID'),
		description: t(
			'admin.settings.statistics.sushiPlatform.sushiPlatformID.description',
		),
		showWhen: 'isSiteSushiPlatform',
	});
}

export function addSiteOrcidFields(
	{addGroup, addFieldOptions, addFieldHtml, addFieldSelect, addFieldText},
	{hasOrcidClientSecret, orcidApiType},
) {
	const enable = {groupId: 'enable'};
	addGroup('enable');
	addGroup('api', {showWhen: 'orcidEnabled'});

	addFieldOptions('orcidEnabled', 'checkbox', {
		...enable,
		label: t('orcid.fieldset'),
		options: [{value: true, label: t('orcid.manager.siteWide.enabled')}],
	});
	addFieldHtml('orcidDescription', {
		...enable,
		description: t('orcid.manager.siteWide.description'),
		isInert: true,
	});
	addFieldText('orcidCustomRedirectBaseUrl', {
		...enable,
		label: t('orcid.manager.siteWide.orcidCustomRedirectBaseUrl'),
		description: t(
			'orcid.manager.siteWide.orcidCustomRedirectBaseUrl.description',
		),
	});
	addOrcidApiFields({addFieldSelect, addFieldText}, {hasOrcidClientSecret});

	return {orcidApiType: orcidApiType ?? 'publicProduction'};
}
