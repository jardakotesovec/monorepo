import {t} from '@/utils/i18n';
import {formTab} from '../settingsFormTab.js';
import {
	addAccessFields,
	addArchivingFields,
	addLicenseFields,
	addPaymentFields,
	addSearchIndexingFields,
	addStatisticsFields,
} from './distributionForms.js';
import {addDoiSetupFields} from './doiForms.js';
import DoiRegistrationSettings from './DoiRegistrationSettings.vue';

/**
 * @param {Object} options
 * @param {boolean} options.hasStatistics - Whether the site leaves the journal something to choose
 */
export function getDistributionTabs({hasStatistics}) {
	return [
		formTab('license', t('submission.license'), {
			group: 'license',
			addFields: addLicenseFields,
		}),
		{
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
		},
		formTab('indexing', t('manager.setup.searchEngineIndexing'), {
			group: 'indexing',
			addFields: addSearchIndexingFields,
		}),
		formTab('access', t('manager.distribution.access'), {
			group: 'access',
			addFields: addAccessFields,
		}),
		formTab('payments', t('manager.paymentMethod'), {
			group: 'payments',
			addFields: addPaymentFields,
		}),
		hasStatistics &&
			formTab('statistics', t('manager.setup.statistics'), {
				group: 'statistics',
				addFields: addStatisticsFields,
			}),
		formTab('archive', t('manager.website.archiving'), {
			group: 'archiving',
			addFields: addArchivingFields,
		}),
	].filter(Boolean);
}
