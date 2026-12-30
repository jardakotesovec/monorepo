import {useLocalize} from '@/composables/useLocalize';
import {getContextPageUrl} from './contextUrls.js';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useHostedContextManagerConfig() {
	const {t} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('common.name'),
				component: 'HostedContextManagerCellName',
				props: {getHomepageUrl: (context) => getContextPageUrl(context)},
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
				name: 'contextEdit',
			},
			can.manageSettings && {
				label: t('grid.action.wizard'),
				icon: 'Settings',
				name: 'contextSetUp',
			},
			can.delete && {
				label: t('grid.action.remove'),
				icon: 'Cancel',
				name: 'contextDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
