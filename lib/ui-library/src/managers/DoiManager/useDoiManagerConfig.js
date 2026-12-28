import {useLocalize} from '@/composables/useLocalize';
import {getDoiFilters} from './doiStatuses.js';

/** What plugins can change with useExtender(): the filters, and what can be done with the chosen items. */
export function useDoiManagerConfig() {
	const {t} = useLocalize();

	/** Each has the `name` of a function of the store, which gets the ids. */
	function getBulkActions({settings}) {
		return [
			settings.can.deposit && {
				label: t('manager.dois.actions.export.label'),
				name: 'doisExport',
			},
			{
				label: t('manager.dois.actions.markRegistered.label'),
				name: 'doisMarkRegistered',
			},
			{
				label: t('manager.dois.actions.markUnregistered.label'),
				name: 'doisMarkUnregistered',
			},
			{
				label: t('manager.dois.actions.markStale.label'),
				name: 'doisMarkStale',
			},
			settings.can.assign && {
				label: t('manager.dois.actions.assign.label'),
				name: 'doisAssign',
			},
			settings.can.deposit && {
				label: t('manager.dois.actions.deposit.label'),
				name: 'doisDeposit',
			},
		].filter(Boolean);
	}

	return {getFilters: ({of}) => getDoiFilters(of), getBulkActions};
}
