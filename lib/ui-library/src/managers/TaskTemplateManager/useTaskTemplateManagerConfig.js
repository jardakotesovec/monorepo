import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useTaskTemplateManagerConfig() {
	const {t, localize} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('taskTemplates.templateName'),
				component: 'TaskTemplateManagerCellName',
			},
			{
				header: t('taskTemplates.templateAutoAddAtStage'),
				component: 'ItemTableCellSwitch',
				props: {
					isOn: ({isAddedAutomatically}) => isAddedAutomatically,
					isDisabled: ({can}) => !can.update,
					getLabel: ({title}) =>
						`${t('taskTemplates.templateAutoAdd')}: ${localize(title)}`,
					action: 'templateToggle',
				},
			},
			{
				header: t('common.moreActions'),
				headerSrOnly: true,
				component: 'TaskTemplateManagerCellActions',
			},
		];
	}

	function getItemActions({can}) {
		return [
			can.update && {
				label: t('common.edit'),
				name: 'templateEdit',
				icon: 'Edit',
			},
			can.delete && {
				label: t('common.delete'),
				name: 'templateDelete',
				icon: 'Cancel',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
