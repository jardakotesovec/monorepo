import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useToolRunManagerConfig() {
	const {t} = useLocalize();
	const {formatShortDateTime} = useDate();

	function getColumns({tool}) {
		return [
			{
				header: t('common.date'),
				props: {getText: ({createdAt}) => formatShortDateTime(createdAt)},
			},
			{
				header: t('common.action'),
				props: {
					getText: ({operation}) =>
						tool.operations.find(({name}) => name === operation)?.title ??
						operation,
				},
			},
			{
				header: t('common.file'),
				props: {
					getText: ({sourceName, result}) => sourceName ?? result?.name ?? '',
				},
			},
			{
				header: t('common.status'),
				component: 'ToolRunManagerCellStatus',
			},
			{
				header: t('manager.importExport.messages'),
				props: {
					getText: ({errorCount, warningCount}) =>
						errorCount + warningCount || '',
				},
			},
		];
	}

	function getItemActions({result, can}) {
		return [
			{label: t('common.view'), icon: 'View', name: 'runView'},
			result && {
				label: t('common.download'),
				icon: 'Download',
				name: 'runDownload',
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'runDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
