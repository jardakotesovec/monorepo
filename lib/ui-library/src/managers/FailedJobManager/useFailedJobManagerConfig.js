import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useFailedJobManagerConfig() {
	const {t} = useLocalize();
	const {formatShortDateTime} = useDate();

	function getColumns() {
		return [
			{
				header: t('admin.jobs.list.displayName'),
				component: 'FailedJobManagerCellName',
			},
			{header: t('admin.jobs.list.id'), props: {getText: ({id}) => id}},
			{
				header: t('admin.jobs.list.queue'),
				props: {getText: ({queue}) => queue},
			},
			{
				header: t('admin.jobs.list.failedAt'),
				props: {getText: ({failedAt}) => formatShortDateTime(failedAt)},
			},
		];
	}

	function getItemActions({can}) {
		return [
			{label: t('common.details'), icon: 'View', name: 'jobShow'},
			can.retry && {
				label: t('admin.jobs.failed.action.redispatch'),
				icon: 'ReinstateReviewer',
				name: 'jobRetry',
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'jobDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
