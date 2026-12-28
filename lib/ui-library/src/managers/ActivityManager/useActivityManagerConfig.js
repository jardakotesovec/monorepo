import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useActivityManagerConfig() {
	const {t} = useLocalize();
	const {formatShortDate} = useDate();

	function getColumns() {
		return [
			{
				header: t('common.date'),
				props: {getText: ({occurredAt}) => formatShortDate(occurredAt)},
			},
			{header: t('common.user'), props: {getText: ({actor}) => actor ?? ''}},
			{header: t('common.event'), component: 'ActivityManagerCellEvent'},
		];
	}

	function getItemActions(entry) {
		return [
			entry.fileUrl && {
				label: t('common.download'),
				name: 'fileDownload',
				icon: 'Download',
			},
			entry.kind === 'email' && {
				label: t('submission.event.viewEmail'),
				name: 'emailView',
				icon: 'Email',
			},
			entry.hasChanges && {
				label: t('common.viewChanges'),
				name: 'changesView',
				icon: 'View',
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
