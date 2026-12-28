import {useLocalize} from '@/composables/useLocalize';
import {getJournalPageUrl} from './journalUrls.js';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useHostedJournalManagerConfig() {
	const {t} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('common.name'),
				component: 'HostedJournalManagerCellName',
				props: {getHomepageUrl: (journal) => getJournalPageUrl(journal)},
			},
			{header: t('context.path'), props: {getText: ({path}) => path}},
			{
				header: t('common.enabled'),
				props: {
					getText: ({isEnabled}) =>
						isEnabled ? t('common.yes') : t('common.no'),
				},
			},
		];
	}

	function getItemActions({isBeingDeleted, can}) {
		if (isBeingDeleted) {
			return [];
		}

		return [
			can.update && {
				label: t('common.edit'),
				icon: 'Edit',
				name: 'journalEdit',
			},
			can.manageSettings && {
				label: t('grid.action.wizard'),
				icon: 'Settings',
				name: 'journalSetUp',
			},
			can.delete && {
				label: t('grid.action.remove'),
				icon: 'Cancel',
				name: 'journalDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
