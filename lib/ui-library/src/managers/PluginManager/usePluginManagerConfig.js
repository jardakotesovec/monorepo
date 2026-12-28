import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function usePluginManagerConfig() {
	const {t} = useLocalize();

	function getColumns() {
		return [
			{header: t('common.name'), component: 'PluginManagerCellName'},
			{
				header: t('common.enabled'),
				component: 'ItemTableCellSwitch',
				props: {
					isOn: ({isEnabled}) => isEnabled,
					isDisabled: ({can}) => !can.update,
					getLabel: ({title}) => `${t('common.enabled')}: ${title}`,
					action: 'pluginToggle',
				},
			},
		];
	}

	function getItemActions({can, isEnabled}) {
		return [
			can.manageSettings && {
				label: t('grid.action.settings'),
				icon: 'Settings',
				name: 'pluginSettings',
			},
			can.update && {
				label: isEnabled
					? t('manager.plugins.disable')
					: t('manager.plugins.enable'),
				icon: isEnabled ? 'Cancel' : 'Complete',
				name: 'pluginToggle',
				isWarnable: isEnabled,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
