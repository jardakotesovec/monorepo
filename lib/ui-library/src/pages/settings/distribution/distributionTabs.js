import {t} from '@/utils/i18n';
import {formTab} from '../settingsFormTab.js';
import {getSettingsTabs} from '../settingsTabs.js';
import {
	addLicenseFields,
	addPaymentFields,
	addSearchIndexingFields,
	addStatisticsFields,
} from './distributionForms.js';
import {addDoiSetupFields} from './doiForms.js';
import DoiRegistrationSettings from './DoiRegistrationSettings.vue';

/**
 * @param {Object} options
 * @param {boolean} options.hasStatistics - Whether the site leaves the context something to choose
 */
export function getDistributionTabs({hasStatistics}) {
	return getSettingsTabs('distribution', {
		license: () =>
			formTab('license', t('submission.license'), {
				group: 'license',
				addFields: addLicenseFields,
			}),
		dois: () => ({
			id: 'dois',
			label: t('manager.dois.title'),
			tabs: [
				formTab('doisSetup', t('manager.setup.dois.setup'), {
					group: 'dois',
					addFields: addDoiSetupFields,
					dependsOn: 'doisRegistration',
				}),
				{
					id: 'doisRegistration',
					label: t('manager.setup.dois.registration'),
					component: DoiRegistrationSettings,
					props: {id: 'doisRegistration', group: 'dois'},
				},
			],
		}),
		indexing: () =>
			formTab('indexing', t('manager.setup.searchEngineIndexing'), {
				group: 'indexing',
				addFields: addSearchIndexingFields,
			}),
		payments: () =>
			formTab('payments', t('manager.paymentMethod'), {
				group: 'payments',
				addFields: addPaymentFields,
			}),
		statistics: () =>
			hasStatistics &&
			formTab('statistics', t('manager.setup.statistics'), {
				group: 'statistics',
				addFields: addStatisticsFields,
			}),
	});
}
