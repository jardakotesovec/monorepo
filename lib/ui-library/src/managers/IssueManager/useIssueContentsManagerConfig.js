import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the articles of an issue. */
export function useIssueContentsManagerConfig() {
	const {t} = useLocalize();

	function getColumns({can}) {
		return [
			{header: t('common.title'), component: 'IssueContentsManagerCellTitle'},
			{
				header: t('editor.issues.pages'),
				props: {getText: ({pages}) => pages ?? ''},
			},
			can.setAccess && {
				header: t('editor.issues.openAccess'),
				component: 'ItemTableCellSwitch',
				props: {
					isOn: ({access}) => access === 'open',
					getLabel: ({title}) => `${t('editor.issues.openAccess')}: ${title}`,
					action: 'articleToggleAccess',
				},
			},
		].filter(Boolean);
	}

	function getItemActions({can}) {
		return [
			{
				label: t('submission.submission'),
				icon: 'View',
				name: 'articleOpen',
			},
			can.update && {
				label: t('editor.issues.remove'),
				icon: 'Cancel',
				name: 'articleRemove',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
